<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Supplier;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErpPaymentController extends Controller
{
    public function index(): View
    {
        $payments = ErpPayment::query()->with(['customer', 'supplier', 'bankAccount'])->latest()->paginate(15);
        $customers = Customer::query()->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();

        return view('company.payments.index', compact('payments', 'customers', 'suppliers', 'bankAccounts'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('erp_payments', 'reference_no')->where('tenant_id', $tenantId)],
            'party_type' => ['required', Rule::in(['customer', 'supplier'])],
            'customer_id' => ['nullable', 'required_if:party_type,customer', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'supplier_id' => ['nullable', 'required_if:party_type,supplier', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordPayment($validated);

        return back()->with('status', 'Payment recorded and balances updated.');
    }
}
