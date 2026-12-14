<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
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
    public function index(Request $request): View
    {
        $query = SalesInvoice::query()->with(['customer', 'order', 'items']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where('number', 'like', "%{$search}%");
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();

        return view('company.invoices.index', compact('invoices'));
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
            $subtotal = 0.0;
            $totalDiscount = 0.0;
            $totalVat = 0.0;

            $prepared = [];
            foreach ($validated['items'] as $item) {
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
                    'product_id' => $item['product_id'] ?? null,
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

        return back()->with('status', 'Invoice created.');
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
}
