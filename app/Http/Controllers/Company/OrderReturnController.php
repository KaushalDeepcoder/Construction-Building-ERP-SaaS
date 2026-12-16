<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\Site;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\Erp\WastageReturnService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderReturnController extends Controller
{
    public function index(Request $request): View
    {
        $query = OrderReturn::query()->with(['order', 'site', 'warehouse', 'items.product']);

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('site', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        $returns = $query->latest('id')->paginate(15)->withQueryString();
        $sites = Site::query()->orderBy('name')->get();

        return view('company.returns.index', compact('returns', 'sites'));
    }

    public function create(): View
    {
        $orders = Order::query()->with(['site', 'items.product'])->latest('id')->get();
        $sites = Site::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('unit')->orderBy('name')->get();

        return view('company.returns.create', compact('orders', 'sites', 'warehouses', 'products'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'type' => ['required', Rule::in(['site_return', 'store_return'])],
            'date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.ordered_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.return_quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.adjust_stock' => ['nullable', 'boolean'],
            'items.*.stock_location' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request, $tenantId, $companyId): void {
            $ret = OrderReturn::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'order_id' => $validated['order_id'] ?? null,
                'site_id' => $validated['site_id'] ?? null,
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'type' => $validated['type'],
                'date' => $validated['date'],
                'status' => 'pending',
                'reason' => $validated['reason'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($validated['items'] as $item) {
                OrderReturnItem::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'order_return_id' => $ret->id,
                    'order_id' => $validated['order_id'] ?? null,
                    'product_id' => $item['product_id'],
                    'ordered_quantity' => $item['ordered_quantity'] ?? 0,
                    'return_quantity' => $item['return_quantity'],
                    'adjust_stock' => (bool) ($item['adjust_stock'] ?? true),
                    'stock_location' => $item['stock_location'] ?? 'main',
                ]);
            }
        });

        return redirect()->route('company.returns.index')->with('status', 'Return recorded.');
    }

    public function show(OrderReturn $orderReturn): View
    {
        $orderReturn->load(['order', 'site', 'warehouse', 'items.product.unit']);

        return view('company.returns.show', compact('orderReturn'));
    }

    public function destroy(OrderReturn $orderReturn): RedirectResponse
    {
        if ($orderReturn->status === 'approved') {
            return back()->withErrors(['return' => 'Approved returns cannot be deleted.']);
        }

        $orderReturn->items()->delete();
        $orderReturn->delete();

        return redirect()->route('company.returns.index')->with('status', 'Return deleted.');
    }

    public function approve(Request $request, OrderReturn $orderReturn, WastageReturnService $service): RedirectResponse
    {
        $service->approveReturn($orderReturn, $request->user()?->id);

        return back()->with('status', 'Return approved and stock restored.');
    }
}
