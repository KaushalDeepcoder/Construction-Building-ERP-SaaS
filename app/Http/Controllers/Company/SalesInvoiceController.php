<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalesInvoiceController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        $query = SalesInvoice::query()->with(['customer', 'order', 'items']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->latest('id')->paginate(15)->withQueryString();
        $customers = Customer::query()->orderBy('name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.invoices.index', compact('invoices', 'customers', 'defaultCurrencyCode'));
    }

    public function create(CompanyContext $companyContext): View
    {
        $orders = Order::query()->with(['customer', 'items.product.unit'])->latest('id')->get();
        $customers = Customer::query()->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('unit')->orderBy('name')->get();
        $defaultVatPercent = (float) ($companyContext->getCompany()?->vat_percent ?? 15.0);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.invoices.create', compact('orders', 'customers', 'products', 'defaultVatPercent', 'defaultCurrencyCode'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'site_order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'invoice_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request, $tenantId, $companyId): void {
            [$prepared, $subtotal, $totalDiscount, $totalVat] = $this->prepareItems($validated['items'], $tenantId, $companyId);

            $invoice = SalesInvoice::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'site_order_id' => $validated['site_order_id'] ?? null,
                'customer_id' => $validated['customer_id'] ?? null,
                'number' => 'INV-'.strtoupper(Str::random(8)),
                'status' => 'draft',
                'invoice_date' => $validated['invoice_date'],
                'subtotal' => round($subtotal, 2),
                'total_discount' => round($totalDiscount, 2),
                'total_vat' => round($totalVat, 2),
                'grand_total' => round($subtotal - $totalDiscount + $totalVat, 2),
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($prepared as $row) {
                $invoice->items()->create($row);
            }
        });

        return redirect()->route('company.invoices.index')->with('status', 'Invoice created.');
    }

    public function show(SalesInvoice $invoice, CompanyContext $companyContext): View
    {
        $invoice->load(['customer', 'order.site', 'items.product']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.invoices.show', compact('invoice', 'defaultCurrencyCode'));
    }

    public function edit(SalesInvoice $invoice, CompanyContext $companyContext): View
    {
        $invoice->load(['items']);
        $orders = Order::query()->with(['customer', 'items.product.unit'])->latest('id')->get();
        $customers = Customer::query()->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('unit')->orderBy('name')->get();
        $defaultVatPercent = (float) ($companyContext->getCompany()?->vat_percent ?? 15.0);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.invoices.edit', compact('invoice', 'orders', 'customers', 'products', 'defaultVatPercent', 'defaultCurrencyCode'));
    }

    public function update(Request $request, SalesInvoice $invoice, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        if ($invoice->status === 'confirmed') {
            return back()->withErrors(['invoice' => 'Confirmed invoices cannot be edited.']);
        }

        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'site_order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'invoice_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($invoice, $validated, $tenantId, $companyId): void {
            [$prepared, $subtotal, $totalDiscount, $totalVat] = $this->prepareItems($validated['items'], $tenantId, $companyId);

            $invoice->update([
                'site_order_id' => $validated['site_order_id'] ?? null,
                'customer_id' => $validated['customer_id'] ?? null,
                'invoice_date' => $validated['invoice_date'],
                'subtotal' => round($subtotal, 2),
                'total_discount' => round($totalDiscount, 2),
                'total_vat' => round($totalVat, 2),
                'grand_total' => round($subtotal - $totalDiscount + $totalVat, 2),
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->items()->delete();
            foreach ($prepared as $row) {
                $invoice->items()->create($row);
            }
        });

        return redirect()->route('company.invoices.index')->with('status', 'Invoice updated.');
    }

    public function destroy(SalesInvoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'confirmed') {
            return back()->withErrors(['invoice' => 'Confirmed invoices cannot be deleted.']);
        }

        $invoice->items()->delete();
        $invoice->delete();

        return redirect()->route('company.invoices.index')->with('status', 'Invoice deleted.');
    }

    public function confirm(SalesInvoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'confirmed') {
            return back();
        }

        $invoice->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        return back()->with('status', 'Invoice confirmed.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: list<array<string, mixed>>, 1: float, 2: float, 3: float}
     */
    private function prepareItems(array $items, int $tenantId, ?int $companyId): array
    {
        $subtotal = 0.0;
        $totalDiscount = 0.0;
        $totalVat = 0.0;
        $prepared = [];

        foreach ($items as $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $discount = (float) ($item['discount'] ?? 0);
            $vatPct = (float) ($item['vat_percent'] ?? 0);
            $net = max(0.0, round($qty * $price - $discount, 2));
            $vatAmt = round($net * ($vatPct / 100), 2);
            $lineTotal = round($net + $vatAmt, 2);

            $subtotal += round($qty * $price, 2);
            $totalDiscount += $discount;
            $totalVat += $vatAmt;

            $prepared[] = [
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'product_id' => $item['product_id'] ?: null,
                'description' => $item['description'],
                'unit' => $item['unit'] ?? null,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount' => $discount,
                'vat_percent' => $vatPct,
                'vat_amount' => $vatAmt,
                'line_total' => $lineTotal,
            ];
        }

        return [$prepared, $subtotal, $totalDiscount, $totalVat];
    }
}
