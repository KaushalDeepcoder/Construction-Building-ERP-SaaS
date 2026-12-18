<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CompanyCurrency;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\Erp\PurchaseToOrderService;
use App\Services\Erp\SiteStockService;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PurchaseController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $query = Purchase::query()->with(['supplier', 'warehouse', 'site', 'generatedOrder']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('site', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }

        if ($currency = strtoupper(trim((string) $request->input('currency')))) {
            $query->where('currency', $currency);
        }

        $purchases = $query->latest('id')->paginate(15)->withQueryString();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);

        return view('company.purchases.index', compact(
            'purchases',
            'suppliers',
            'warehouses',
            'sites',
            'enabledCurrencies',
            'defaultCurrencyCode'
        ));
    }

    public function create(CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with(['category', 'unit', 'images'])->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $defaultVatPercent = (float) ($companyContext->getCompany()?->vat_percent ?? 0);
        $nextPurchaseNumber = $this->generatePurchaseNumber($companyContext->getCompany()?->tenant_id);

        return view('company.purchases.create', compact(
            'suppliers',
            'sites',
            'products',
            'bankAccounts',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'defaultVatPercent',
            'nextPurchaseNumber'
        ));
    }

    public function store(
        Request $request,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService,
        ErpLedgerService $ledger
    ): RedirectResponse {
        $tenantId = $context->getTenantId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('purchases', 'reference_no')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'purchase_date' => ['required', 'date'],
            'currency' => ['nullable', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges_note' => ['nullable', 'string', 'max:255'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required_without:product_id', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'product_id' => ['required_without:items', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required_without:items', 'numeric', 'min:0.001'],
            'unit_price' => ['required_without:items', 'numeric', 'min:0'],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'payment_reference' => ['nullable', 'string', 'max:60'],
        ]);

        $currency = strtoupper(trim((string) ($validated['currency'] ?? $defaultCurrencyCode))) ?: $defaultCurrencyCode;
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);

        $validated['company_id'] = $company?->id;
        $validated['base_currency_code'] = $company->default_currency_code;
        $validated['currency'] = $currency;
        $validated['exchange_rate'] = $exchangeRate;

        $paymentStatus = (string) ($validated['payment_status'] ?? 'unpaid');
        $paymentMethod = (string) ($validated['payment_method'] ?? 'bank_transfer');
        if ($paymentStatus !== 'unpaid' && $paymentMethod !== 'cash' && empty($validated['bank_account_id'])) {
            return back()->withInput()->withErrors(['bank_account_id' => 'Please select a bank account for this payment method.']);
        }

        $purchase = $ledger->recordPurchase($tenantId, $validated, (int) $request->user()->id);

        $message = 'Purchase recorded and stock updated.';
        if ($purchase->generatedOrder) {
            $message .= " Converted to Order #{$purchase->generatedOrder->order_number}.";
        }

        $defaultTotal = $purchase->toDefaultAmount((float) $purchase->total_amount);
        $payNowInPurchaseCurrency = round((float) ($validated['payment_amount'] ?? 0), 2);
        $payNow = match ($paymentStatus) {
            'paid' => $defaultTotal,
            'partial' => min($defaultTotal, $purchase->toDefaultAmount($payNowInPurchaseCurrency)),
            default => 0.0,
        };

        if ($payNow >= 0.01) {
            $payRef = trim((string) ($validated['payment_reference'] ?? '')) ?: ('PAY-'.strtoupper(Str::random(6)));
            $ledger->recordPayment([
                'reference_no' => $payRef,
                'party_type' => 'supplier',
                'supplier_id' => $purchase->supplier_id,
                'bank_account_id' => $paymentMethod === 'cash' ? null : ($validated['bank_account_id'] ?? null),
                'amount' => $payNow,
                'payment_date' => $purchase->purchase_date,
                'payment_method' => $paymentMethod,
                'notes' => "Purchase #{$purchase->reference_no}",
            ]);
            $message .= ' Payment recorded.';
        }

        return redirect()->route('company.purchases.index')->with('status', $message);
    }

    public function show(Purchase $purchase, CompanyContext $companyContext): View
    {
        $purchase->load(['supplier', 'warehouse', 'site', 'items.product.unit', 'generatedOrder']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.purchases.show', compact('purchase', 'defaultCurrencyCode'));
    }

    public function edit(Purchase $purchase, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $purchase->load(['items.product.category', 'items.product.unit', 'items.product.images']);
        $suppliers = Supplier::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $products = Product::query()->with(['category', 'unit', 'images'])->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $defaultVatPercent = (float) ($purchase->vat_percent ?? $companyContext->getCompany()?->vat_percent ?? 0);

        return view('company.purchases.edit', compact(
            'purchase',
            'suppliers',
            'sites',
            'products',
            'bankAccounts',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'defaultVatPercent'
        ));
    }

    public function update(
        Request $request,
        Purchase $purchase,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService,
        ErpLedgerService $ledger,
        PurchaseToOrderService $purchaseToOrder
    ): RedirectResponse {
        $tenantId = $context->getTenantId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('purchases', 'reference_no')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($purchase->id)],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'purchase_date' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges_note' => ['nullable', 'string', 'max:255'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $currency = strtoupper(trim((string) $validated['currency']));
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);

        $userId = (int) $request->user()->id;
        DB::transaction(function () use ($purchase, $validated, $currency, $exchangeRate, $tenantId, $ledger, $purchaseToOrder, $company, $userId): void {
            $purchase->load('items.product');
            $oldSiteId = (int) $purchase->site_id;
            $oldWarehouseId = (int) $purchase->warehouse_id;
            $oldSupplierId = (int) $purchase->supplier_id;
            $oldDefaultTotal = $purchase->toDefaultAmount((float) $purchase->total_amount);

            if ($oldSiteId > 0) {
                $siteStock = app(SiteStockService::class);
                foreach ($purchase->items as $oldItem) {
                    $qtyStock = $oldItem->product ? $oldItem->product->purchaseQtyToStock((float) $oldItem->quantity) : (float) $oldItem->quantity;
                    $siteStock->change($oldSiteId, (int) $oldItem->product_id, $qtyStock, 'out', 'main', $oldItem, $userId, "Purchase #{$purchase->reference_no} updated");
                }
            } elseif ($oldWarehouseId > 0) {
                foreach ($purchase->items as $oldItem) {
                    $ledger->adjustStock($tenantId, $oldWarehouseId, (int) $oldItem->product_id, -(float) $oldItem->quantity);
                }
            }
            Supplier::query()->whereKey($oldSupplierId)->decrement('current_balance', $oldDefaultTotal);

            $subtotal = 0.0;
            foreach ($validated['items'] as $item) {
                $subtotal += round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            }
            $subtotal = round($subtotal, 2);
            $otherCharges = round((float) ($validated['other_charges'] ?? 0), 2);
            $vatPercent = round((float) ($validated['vat_percent'] ?? 0), 2);
            $tax = round($subtotal * ($vatPercent / 100), 2);
            $total = round($subtotal + $otherCharges + $tax, 2);
            $newWarehouseId = $validated['warehouse_id'] ?? $purchase->warehouse_id ?? Warehouse::query()->value('id');

            $purchase->update([
                'reference_no' => $validated['reference_no'],
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $newWarehouseId,
                'site_id' => $validated['site_id'] ?? null,
                'purchase_date' => $validated['purchase_date'],
                'subtotal' => $subtotal,
                'other_charges' => $otherCharges,
                'other_charges_note' => $validated['other_charges_note'] ?? null,
                'vat_percent' => $vatPercent,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'base_currency_code' => $company->default_currency_code,
                'base_currency_amount' => round($total * $exchangeRate, 2),
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchase->items()->delete();
            $siteStock = app(SiteStockService::class);
            $newSiteId = (int) ($validated['site_id'] ?? 0);
            foreach ($validated['items'] as $item) {
                $qty = (float) $item['quantity'];
                $price = (float) $item['unit_price'];
                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => round($qty * $price, 2),
                ]);
                if ($newSiteId > 0) {
                    $prod = Product::query()->findOrFail($item['product_id']);
                    $siteStock->change($newSiteId, (int) $item['product_id'], $prod->purchaseQtyToStock($qty), 'in', 'main', $purchaseItem, $userId, "Purchase #{$purchase->reference_no} updated");
                } elseif ($newWarehouseId) {
                    $ledger->adjustStock($tenantId, (int) $newWarehouseId, (int) $item['product_id'], $qty);
                }
            }

            Supplier::query()->whereKey($validated['supplier_id'])->increment('current_balance', $purchase->toDefaultAmount($total));

            $purchaseToOrder->syncForPurchase($purchase->fresh());
        });

        return redirect()->route('company.purchases.index')->with('status', 'Purchase updated successfully.');
    }

    public function destroy(Purchase $purchase, TenantContext $context, ErpLedgerService $ledger, PurchaseToOrderService $purchaseToOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($purchase, $context, $ledger, $purchaseToOrder): void {
                $purchaseToOrder->handlePurchaseDeleting($purchase);

                $purchase->load('items.product');
                $tenantId = $context->getTenantId();
                if ($purchase->site_id) {
                    $siteStock = app(SiteStockService::class);
                    foreach ($purchase->items as $item) {
                        $qtyStock = $item->product ? $item->product->purchaseQtyToStock((float) $item->quantity) : (float) $item->quantity;
                        $siteStock->change((int) $purchase->site_id, (int) $item->product_id, $qtyStock, 'out', 'main', $item, auth()->id(), "Purchase #{$purchase->reference_no} deleted");
                    }
                } elseif ($purchase->warehouse_id) {
                    foreach ($purchase->items as $item) {
                        $ledger->adjustStock($tenantId, (int) $purchase->warehouse_id, (int) $item->product_id, -(float) $item->quantity);
                    }
                }

                Supplier::query()->whereKey($purchase->supplier_id)->decrement('current_balance', $purchase->toDefaultAmount((float) $purchase->total_amount));
                $purchase->delete();
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['purchase' => $e->getMessage()]);
        }

        return redirect()->route('company.purchases.index')->with('status', 'Purchase deleted.');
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

    private function generatePurchaseNumber(?int $tenantId): string
    {
        $prefix = 'PUR-'.now()->format('Ymd').'-';
        $seq = Purchase::query()
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('reference_no', 'like', $prefix.'%')
            ->count() + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = Purchase::query()
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('reference_no', $candidate)
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}
