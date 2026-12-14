<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderCustomProduct;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Site;
use App\Services\CompanyContext;
use App\Services\Erp\OrderWorkflowService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()->with(['site', 'customer', 'items.product']);

        if ($request->boolean('lpo') || $request->routeIs('company.lpos.*')) {
            $query->where('is_lpo', true);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where('order_number', 'like', "%{$search}%");
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('company.orders.index', compact('orders'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'expected_delivery_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:30'],
            'is_lpo' => ['nullable', 'boolean'],
            'is_custom_product' => ['nullable', 'boolean'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'items.*.warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.deduct_stock' => ['nullable', 'boolean'],
            'items.*.deduction_store' => ['nullable', 'string', 'max:100'],
            'custom_products' => ['nullable', 'array'],
            'custom_products.*.custom_note' => ['nullable', 'string', 'max:255'],
            'custom_products.*.quantity' => ['nullable', 'numeric', 'min:0.001'],
            'custom_products.*.product_details' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($validated, $request, $tenantId, $companyId): void {
            $subtotal = 0.0;
            foreach ($validated['items'] as $item) {
                $subtotal += round((float) $item['quantity'] * (float) ($item['unit_price'] ?? 0), 2);
            }
            $otherCharges = (float) ($validated['other_charges'] ?? 0);
            $vatPercent = (float) ($validated['vat_percent'] ?? ($companyContext = app(CompanyContext::class)->getCompany()?->vat_percent ?? 15.0));
            $totalVat = round(($subtotal + $otherCharges) * ($vatPercent / 100), 2);
            $grandTotal = round($subtotal + $otherCharges + $totalVat, 2);

            $order = Order::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'order_number' => 'ORD-'.strtoupper(Str::random(8)),
                'site_id' => $validated['site_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
                'is_lpo' => (bool) ($validated['is_lpo'] ?? false),
                'is_custom_product' => (bool) ($validated['is_custom_product'] ?? ! empty($validated['custom_products'])),
                'other_charges' => $otherCharges,
                'vat_percent' => $vatPercent,
                'subtotal' => $subtotal,
                'total_vat' => $totalVat,
                'grand_total' => $grandTotal,
                'status' => 'pending',
                'note' => $validated['note'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($validated['items'] as $item) {
                $unitPrice = (float) ($item['unit_price'] ?? Product::find($item['product_id'])?->selling_price ?? 0);
                OrderItem::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'supplier_id' => $item['supplier_id'] ?? null,
                    'warehouse_id' => $item['warehouse_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'line_total' => round((float) $item['quantity'] * $unitPrice, 2),
                    'deduct_stock' => (bool) ($item['deduct_stock'] ?? true),
                    'deduction_store' => $item['deduction_store'] ?? null,
                    'status' => 'pending',
                ]);
            }

            foreach ($validated['custom_products'] ?? [] as $cp) {
                OrderCustomProduct::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'order_id' => $order->id,
                    'custom_note' => $cp['custom_note'] ?? null,
                    'product_details' => $cp['product_details'] ?? [],
                    'quantity' => $cp['quantity'] ?? 1,
                ]);
            }
        });

        return back()->with('status', 'Order created.');
    }

    public function approve(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->approve($order, $request->user()?->id);

        return back()->with('status', 'Order approved and stock deducted.');
    }

    public function deliver(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->markOutForDelivery($order, $request->input('driver_name'), $request->input('vehicle_number'), $request->user()?->id);

        return back()->with('status', 'Order marked out for delivery.');
    }

    public function complete(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->markDelivered($order);

        return back()->with('status', 'Order delivered.');
    }

    public function reject(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->reject($order, $request->input('rejected_note'), $request->user()?->id);

        return back()->with('status', 'Order rejected.');
    }
}
