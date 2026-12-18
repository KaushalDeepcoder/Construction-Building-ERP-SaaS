<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\CompanyCurrency;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCustomProduct;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\Erp\OrderInvoiceService;
use App\Services\Erp\OrderWorkflowService;
use App\Services\SiteService;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $query = Order::query()->with(['site', 'customer', 'generatedPurchase', 'items.product']);

        if ($request->boolean('lpo')) {
            $query->where('is_lpo', true);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }
        if ($currency = strtoupper(trim((string) $request->input('currency')))) {
            $query->where('currency', $currency);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('site', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('generatedPurchase', fn ($pq) => $pq->where('reference_no', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest('id')->paginate(15)->withQueryString();
        $sites = Site::query()->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);

        return view('company.orders.index', compact('orders', 'sites', 'enabledCurrencies', 'defaultCurrencyCode'));
    }

    public function create(CompanyContext $companyContext, CurrencyService $currencyService, SiteService $siteService): View
    {
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        $sites = Site::query()->with(['customers', 'managers'])->orderBy('name')->get();
        $customers = Customer::query()->orderBy('name')->get();
        $supervisors = $siteService->eligibleSupervisors($company);
        $products = Product::query()->where('is_active', true)->with(['category', 'unit', 'images'])->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $defaultVatPercent = (float) ($company?->vat_percent ?? 15.0);

        return view('company.orders.create', compact(
            'sites',
            'customers',
            'supervisors',
            'products',
            'suppliers',
            'warehouses',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'defaultVatPercent'
        ));
    }

    public function store(
        Request $request,
        TenantContext $tenantContext,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $tenantId = $tenantContext->getTenantId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        $companyId = $company?->id;
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'site_manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'expected_delivery_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:30'],
            'is_lpo' => ['nullable', 'boolean'],
            'is_custom_product' => ['nullable', 'boolean'],
            'currency' => ['nullable', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges_note' => ['nullable', 'string', 'max:255'],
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

        $currency = strtoupper(trim((string) ($validated['currency'] ?? $defaultCurrencyCode))) ?: $defaultCurrencyCode;
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);

        $order = DB::transaction(function () use ($validated, $request, $tenantId, $companyId, $company, $currency, $exchangeRate): Order {
            $subtotal = 0.0;
            foreach ($validated['items'] as $item) {
                $unitPrice = (float) ($item['unit_price'] ?? Product::find($item['product_id'])?->selling_price ?? 0);
                $subtotal += round((float) $item['quantity'] * $unitPrice, 2);
            }
            $otherCharges = (float) ($validated['other_charges'] ?? 0);
            $vatPercent = (float) ($validated['vat_percent'] ?? ($company?->vat_percent ?? 15.0));
            $totalVat = round($subtotal * ($vatPercent / 100), 2);
            $grandTotal = round($subtotal + $otherCharges + $totalVat, 2);

            $order = Order::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'order_number' => 'ORD-'.strtoupper(Str::random(8)),
                'site_id' => $validated['site_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'site_manager_id' => $validated['site_manager_id'] ?? null,
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
                'is_lpo' => (bool) ($validated['is_lpo'] ?? false),
                'is_custom_product' => (bool) ($validated['is_custom_product'] ?? ! empty($validated['custom_products'])),
                'other_charges' => $otherCharges,
                'other_charges_note' => $validated['other_charges_note'] ?? null,
                'vat_percent' => $vatPercent,
                'subtotal' => $subtotal,
                'total_vat' => $totalVat,
                'grand_total' => $grandTotal,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'base_currency_code' => $company->default_currency_code,
                'base_currency_amount' => round($grandTotal * $exchangeRate, 2),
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

            return $order;
        });

        app(OrderInvoiceService::class)->syncForOrder($order->fresh());

        return redirect()->route('company.orders.index')->with('status', 'Order created.');
    }

    public function show(Order $order, CompanyContext $companyContext): View
    {
        $order->load(['site', 'customer', 'siteManager', 'generatedPurchase', 'items.product.unit', 'items.warehouse', 'items.supplier']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.orders.show', compact('order', 'defaultCurrencyCode'));
    }

    public function edit(Order $order, CompanyContext $companyContext, CurrencyService $currencyService, SiteService $siteService): View
    {
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        $order->load(['items.product']);
        $sites = Site::query()->with(['customers', 'managers'])->orderBy('name')->get();
        $customers = Customer::query()->orderBy('name')->get();
        $supervisors = $siteService->eligibleSupervisors($company);
        $products = Product::query()->with(['category', 'unit', 'images'])->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $defaultVatPercent = (float) ($order->vat_percent ?? $company?->vat_percent ?? 15.0);

        return view('company.orders.edit', compact(
            'order',
            'sites',
            'customers',
            'supervisors',
            'products',
            'suppliers',
            'warehouses',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'defaultVatPercent'
        ));
    }

    public function update(
        Request $request,
        Order $order,
        TenantContext $tenantContext,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        if (in_array((string) $order->status, ['outfordelivery', 'delivered', 'completed'], true)) {
            return back()->withErrors(['order' => "Cannot edit order #{$order->order_number} because its status is {$order->status}."]);
        }

        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'site_manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'expected_delivery_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:30'],
            'is_lpo' => ['nullable', 'boolean'],
            'currency' => ['required', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges_note' => ['nullable', 'string', 'max:255'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'items.*.warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.deduct_stock' => ['nullable', 'boolean'],
        ]);

        $currency = strtoupper(trim((string) $validated['currency']));
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);

        DB::transaction(function () use ($order, $validated, $tenantId, $companyId, $currency, $exchangeRate, $company): void {
            $subtotal = 0.0;
            foreach ($validated['items'] as $item) {
                $unitPrice = (float) ($item['unit_price'] ?? 0);
                $subtotal += round((float) $item['quantity'] * $unitPrice, 2);
            }
            $otherCharges = (float) ($validated['other_charges'] ?? 0);
            $vatPercent = (float) ($validated['vat_percent'] ?? 0);
            $totalVat = round($subtotal * ($vatPercent / 100), 2);
            $grandTotal = round($subtotal + $otherCharges + $totalVat, 2);

            $order->update([
                'site_id' => $validated['site_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'site_manager_id' => $validated['site_manager_id'] ?? null,
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
                'is_lpo' => (bool) ($validated['is_lpo'] ?? false),
                'other_charges' => $otherCharges,
                'other_charges_note' => $validated['other_charges_note'] ?? null,
                'vat_percent' => $vatPercent,
                'subtotal' => $subtotal,
                'total_vat' => $totalVat,
                'grand_total' => $grandTotal,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'base_currency_code' => $company->default_currency_code,
                'base_currency_amount' => round($grandTotal * $exchangeRate, 2),
                'note' => $validated['note'] ?? null,
            ]);

            $order->items()->delete();
            foreach ($validated['items'] as $item) {
                $unitPrice = (float) ($item['unit_price'] ?? 0);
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
                    'status' => $order->status,
                ]);
            }
        });

        app(OrderInvoiceService::class)->syncForOrder($order->fresh());

        return redirect()->route('company.orders.index')->with('status', 'Order updated.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        if (in_array((string) $order->status, ['outfordelivery', 'delivered', 'completed'], true)) {
            return back()->withErrors(['order' => "Cannot delete order #{$order->order_number} because its status is {$order->status}."]);
        }

        if ($order->salesInvoices()->where('status', 'confirmed')->exists()) {
            return back()->withErrors(['order' => "Cannot delete order #{$order->order_number} because it has confirmed invoices."]);
        }

        $order->salesInvoices()->where('status', 'draft')->update(['site_order_id' => null]);
        $order->items()->delete();
        $order->delete();

        return redirect()->route('company.orders.index')->with('status', 'Order deleted.');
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

    /**
     * @return array{0: Collection<int, CompanyCurrency>, 1: string}
     */
    private function currencyContext(CompanyContext $companyContext, CurrencyService $currencyService): array
    {
        $company = $companyContext->getCompany();
        if (! $company) {
            return [new Collection, 'USD'];
        }

        $enabled = $currencyService->enabledForCompany($company);
        $default = $company->default_currency_code ?: ($enabled->first()?->currency?->code ?? 'USD');

        return [$enabled, $default];
    }
}
