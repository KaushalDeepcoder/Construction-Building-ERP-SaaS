<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Supplier;
use App\Services\CompanyContext;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErpPaymentController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, null);
    }

    public function customers(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, 'customer');
    }

    public function suppliers(Request $request, CompanyContext $companyContext): View
    {
        return $this->renderList($request, $companyContext, 'supplier');
    }

    public function createCustomer(CompanyContext $companyContext): View
    {
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.payments.create', [
            'partyType' => 'customer',
            'customers' => $customers,
            'suppliers' => collect(),
            'bankAccounts' => $bankAccounts,
            'defaultCurrencyCode' => $defaultCurrencyCode,
        ]);
    }

    public function createSupplier(CompanyContext $companyContext): View
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.payments.create', [
            'partyType' => 'supplier',
            'customers' => collect(),
            'suppliers' => $suppliers,
            'bankAccounts' => $bankAccounts,
            'defaultCurrencyCode' => $defaultCurrencyCode,
        ]);
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:60', Rule::unique('erp_payments', 'reference_no')->where('tenant_id', $tenantId)],
            'party_type' => ['required', Rule::in(['customer', 'supplier'])],
            'customer_id' => ['nullable', 'required_if:party_type,customer', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'supplier_id' => ['nullable', 'required_if:party_type,supplier', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (empty($validated['reference_no'])) {
            $validated['reference_no'] = 'PAY-'.strtoupper(Str::random(6));
        }

        if ($validated['payment_method'] === 'cash') {
            $validated['bank_account_id'] = null;
        } elseif (empty($validated['bank_account_id'])) {
            return back()->withInput()->withErrors(['bank_account_id' => 'Please select a bank account for this payment method.']);
        }

        $ledger->recordPayment($validated);

        $redirectRoute = $validated['party_type'] === 'customer'
            ? 'company.customer-payments.index'
            : 'company.supplier-payments.index';

        return redirect()->route($redirectRoute)->with('status', 'Payment recorded and balances updated.');
    }

    public function destroy(ErpPayment $payment): RedirectResponse
    {
        DB::transaction(function () use ($payment): void {
            $amount = (float) $payment->amount;
            if ($payment->party_type === 'customer' && $payment->customer_id) {
                Customer::query()->whereKey($payment->customer_id)->increment('current_balance', $amount);
                if ($payment->bank_account_id) {
                    BankAccount::query()->whereKey($payment->bank_account_id)->decrement('current_balance', $amount);
                }
            } elseif ($payment->party_type === 'supplier' && $payment->supplier_id) {
                Supplier::query()->whereKey($payment->supplier_id)->increment('current_balance', $amount);
                if ($payment->bank_account_id) {
                    BankAccount::query()->whereKey($payment->bank_account_id)->increment('current_balance', $amount);
                }
            }
            $payment->delete();
        });

        return back()->with('status', 'Payment deleted and balances reversed.');
    }

    private function renderList(Request $request, CompanyContext $companyContext, ?string $partyType): View
    {
        $query = ErpPayment::query()->with(['customer', 'supplier', 'bankAccount']);

        if ($partyType) {
            $query->where('party_type', $partyType);
        } elseif ($filterParty = $request->input('party_type')) {
            $query->where('party_type', $filterParty);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }
        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }
        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }
        if ($from = $request->input('date_from')) {
            $query->whereDate('payment_date', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $query->whereDate('payment_date', '<=', $to);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $payments = $query->latest('payment_date')->latest('id')->paginate(15)->withQueryString();
        $customers = Customer::query()->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.payments.index', compact(
            'payments',
            'customers',
            'suppliers',
            'bankAccounts',
            'partyType',
            'defaultCurrencyCode'
        ));
    }
}
