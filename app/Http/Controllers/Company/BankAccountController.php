<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\ErpPayment;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        $query = BankAccount::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('bank_name', 'like', "%{$search}%")
                    ->orWhere('account_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $bankAccounts = $query->orderBy('bank_name')->paginate(15)->withQueryString();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.bank_accounts.index', compact('bankAccounts', 'defaultCurrencyCode'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'max:80', Rule::unique('bank_accounts', 'account_number')->where('tenant_id', $tenantId)],
            'opening_balance' => ['nullable', 'numeric'],
        ]);

        $bal = (float) ($validated['opening_balance'] ?? 0);
        BankAccount::create($validated + ['opening_balance' => $bal, 'current_balance' => $bal, 'is_active' => true]);

        return back()->with('status', 'Bank account created.');
    }

    public function show(BankAccount $bankAccount, CompanyContext $companyContext): View
    {
        $payments = ErpPayment::query()
            ->with(['customer', 'supplier'])
            ->where('bank_account_id', $bankAccount->id)
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15);

        $statements = BankStatement::query()
            ->where('bank_account_id', $bankAccount->id)
            ->latest('id')
            ->get();

        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.bank_accounts.show', compact('bankAccount', 'payments', 'statements', 'defaultCurrencyCode'));
    }

    public function edit(BankAccount $bankAccount): View
    {
        return view('company.bank_accounts.edit', compact('bankAccount'));
    }

    public function update(Request $request, BankAccount $bankAccount, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'max:80', Rule::unique('bank_accounts', 'account_number')->where('tenant_id', $tenantId)->ignore($bankAccount->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $bankAccount->update($validated);

        return redirect()->route('company.bank-accounts.index')->with('status', 'Bank account updated.');
    }

    public function toggleStatus(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->update(['is_active' => ! $bankAccount->is_active]);

        return back()->with('status', 'Bank account status updated.');
    }

    public function destroy(BankAccount $bankAccount): RedirectResponse
    {
        if (ErpPayment::query()->where('bank_account_id', $bankAccount->id)->exists()
            || BankStatement::query()->where('bank_account_id', $bankAccount->id)->exists()) {
            return back()->withErrors(['bank_account' => 'Cannot delete bank account with linked payments or statements.']);
        }

        $bankAccount->delete();

        return redirect()->route('company.bank-accounts.index')->with('status', 'Bank account deleted.');
    }
}
