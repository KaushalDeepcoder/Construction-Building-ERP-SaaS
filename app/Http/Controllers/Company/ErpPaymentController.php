<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Concerns\InteractsWithSiteAccess;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\Customer;
use App\Models\FinancePayment;
use App\Models\Supplier;
use App\Services\CompanyContext;
use App\Services\Erp\FinancePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ErpPaymentController extends Controller
{
    use InteractsWithSiteAccess;

    public function index(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, null);
    }

    public function customers(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, FinancePayment::KIND_CUSTOMER_RECEIPT);
    }

    public function suppliers(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, FinancePayment::KIND_SUPPLIER_PAYMENT);
    }

    public function createCustomer(CompanyContext $companyContext, FinancePaymentService $payments): View
    {
        return $this->renderCreate($companyContext, $payments, FinancePayment::KIND_CUSTOMER_RECEIPT);
    }

    public function createSupplier(CompanyContext $companyContext, FinancePaymentService $payments): View
    {
        return $this->renderCreate($companyContext, $payments, FinancePayment::KIND_SUPPLIER_PAYMENT);
    }

    public function store(Request $request, FinancePaymentService $payments): RedirectResponse
    {
        $kind = $request->input('kind') === FinancePayment::KIND_SUPPLIER_PAYMENT
            ? FinancePayment::KIND_SUPPLIER_PAYMENT
            : FinancePayment::KIND_CUSTOMER_RECEIPT;

        $payload = $this->payloadFromRequest($request, $kind);

        try {
            $message = DB::transaction(function () use ($request, $payments, $kind, $payload): string {
                $payment = $payments->save($kind, $payload, null, $request->user()?->id);
                $this->assertSiteSelectable($payment->site_id, true);

                if ($request->boolean('confirm')) {
                    $payments->confirm($payment, $request->user()?->id);

                    return 'Payment confirmed. Settlement, balances, and journal updated.';
                }

                return 'Payment saved as draft.';
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $redirectRoute = $kind === FinancePayment::KIND_CUSTOMER_RECEIPT
            ? 'company.customer-payments.index'
            : 'company.supplier-payments.index';

        return redirect()->route($redirectRoute)->with('status', $message);
    }

    public function show(FinancePayment $payment, CompanyContext $companyContext): View
    {
        $this->abortUnlessSiteAccessible($payment->site_id);
        $payment->load(['customer', 'supplier', 'bankAccount', 'cashInHand.user', 'cashInHand.site', 'order', 'salesInvoice', 'purchase']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.payments.show', compact('payment', 'defaultCurrencyCode'));
    }

    public function confirm(Request $request, FinancePayment $payment, FinancePaymentService $payments): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($payment->site_id);

        try {
            $payments->confirm($payment, $request->user()?->id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Payment confirmed. Settlement, balances, and journal updated.');
    }

    public function destroy(FinancePayment $payment, FinancePaymentService $payments): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($payment->site_id);

        try {
            $payments->delete($payment);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Draft payment deleted.');
    }

    public function openDocuments(Request $request, FinancePaymentService $payments): JsonResponse
    {
        if ($request->filled('customer_id')) {
            return response()->json($payments->openCustomerDocuments($request->integer('customer_id'), $this->permittedSiteIds()));
        }

        if ($request->filled('supplier_id')) {
            return response()->json([
                'purchases' => $payments->openSupplierDocuments($request->integer('supplier_id'), $this->permittedSiteIds()),
            ]);
        }

        return response()->json(['orders' => [], 'invoices' => [], 'purchases' => []]);
    }

    private function renderCreate(CompanyContext $companyContext, FinancePaymentService $payments, string $kind): View
    {
        $isCustomer = $kind === FinancePayment::KIND_CUSTOMER_RECEIPT;
        $customers = $isCustomer
            ? Customer::query()->where('is_active', true)->orderBy('name')->get()
            : collect();
        $suppliers = ! $isCustomer
            ? Supplier::query()->where('is_active', true)->orderBy('name')->get()
            : collect();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $cashHolders = $this->scopeToAccessibleSites(CashInHand::query())
            ->with(['user', 'site'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        $prefillCustomerId = request()->integer('customer_id') ?: null;
        $prefillSupplierId = request()->integer('supplier_id') ?: null;
        $prefillOrderId = request()->integer('order') ?: null;
        $prefillInvoiceId = request()->integer('invoice') ?: null;
        $prefillBillId = request()->integer('bill') ?: null;

        $openDocs = ['orders' => [], 'invoices' => [], 'purchases' => []];
        if ($isCustomer && $prefillCustomerId) {
            $openDocs = array_merge($openDocs, $payments->openCustomerDocuments($prefillCustomerId, $this->permittedSiteIds()));
        } elseif (! $isCustomer && $prefillSupplierId) {
            $openDocs['purchases'] = $payments->openSupplierDocuments($prefillSupplierId, $this->permittedSiteIds());
        }

        return view('company.payments.create', [
            'kind' => $kind,
            'partyType' => $isCustomer ? 'customer' : 'supplier',
            'customers' => $customers,
            'suppliers' => $suppliers,
            'bankAccounts' => $bankAccounts,
            'cashHolders' => $cashHolders,
            'defaultCurrencyCode' => $defaultCurrencyCode,
            'openDocs' => $openDocs,
            'prefillCustomerId' => $prefillCustomerId,
            'prefillSupplierId' => $prefillSupplierId,
            'prefillOrderId' => $prefillOrderId,
            'prefillInvoiceId' => $prefillInvoiceId,
            'prefillBillId' => $prefillBillId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFromRequest(Request $request, string $kind): array
    {
        $method = (string) $request->input('method', 'bank');
        // Map legacy UI values
        $method = match ($method) {
            'bank_transfer', 'upi' => 'bank',
            'cash_in_hand' => 'cash',
            default => $method,
        };

        $payload = [
            'payment_date' => $request->input('payment_date'),
            'method' => $method,
            'amount' => $request->input('amount'),
            'reference' => $request->input('reference'),
            'notes' => $request->input('notes'),
            'bank_account_id' => $request->input('bank_account_id'),
            'cash_in_hand_id' => $request->input('cash_in_hand_id'),
            'withholding_vat_rate' => $request->input('withholding_vat_rate', 0),
            'withholding_vat_amount' => $request->input('withholding_vat_amount', 0),
            'withholding_tax_rate' => $request->input('withholding_tax_rate', 0),
            'withholding_tax_amount' => $request->input('withholding_tax_amount', 0),
        ];

        if ($kind === FinancePayment::KIND_CUSTOMER_RECEIPT) {
            $docType = $request->input('document_type', 'order');
            $payload['customer_id'] = $request->input('customer_id');
            $payload['order_id'] = $docType === 'order' ? $request->input('order_id') : null;
            $payload['sales_invoice_id'] = $docType === 'sales_invoice' ? $request->input('sales_invoice_id') : null;
        } else {
            $payload['supplier_id'] = $request->input('supplier_id');
            $payload['product_purchase_id'] = $request->input('product_purchase_id');
        }

        return $payload;
    }

    private function renderList(Request $request, CompanyContext $companyContext, ?string $kind): View
    {
        $query = $this->scopeToAccessibleSites(FinancePayment::query(), 'site_id', true)
            ->with(['customer', 'supplier', 'bankAccount', 'cashInHand.user', 'order', 'salesInvoice', 'purchase'])
            ->whereIn('kind', [FinancePayment::KIND_CUSTOMER_RECEIPT, FinancePayment::KIND_SUPPLIER_PAYMENT]);

        if ($kind) {
            $query->where('kind', $kind);
        } elseif ($filterKind = $request->input('kind')) {
            $query->where('kind', $filterKind);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }
        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($method = $request->input('method')) {
            $query->where('method', $method);
        }
        if ($from = $request->input('date_from')) {
            $query->whereDate('payment_date', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $query->whereDate('payment_date', '<=', $to);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $payments = $query->latest('payment_date')->latest('id')->paginate(15)->withQueryString();
        $customers = Customer::query()->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        $partyType = match ($kind) {
            FinancePayment::KIND_CUSTOMER_RECEIPT => 'customer',
            FinancePayment::KIND_SUPPLIER_PAYMENT => 'supplier',
            default => null,
        };

        return view('company.payments.index', compact(
            'payments',
            'customers',
            'suppliers',
            'partyType',
            'kind',
            'defaultCurrencyCode'
        ));
    }
}
