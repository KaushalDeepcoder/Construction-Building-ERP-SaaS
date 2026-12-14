<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\Site;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $expenses = Expense::query()->with(['site', 'bankAccount'])->latest()->paginate(15);
        $sites = Site::query()->orderBy('name')->get();
        $accounts = Account::query()->where('type', 'expense')->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();

        return view('company.expenses.index', compact('expenses', 'sites', 'accounts', 'bankAccounts'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'account_id' => ['nullable', Rule::exists('accounts', 'id')->where('tenant_id', $tenantId)],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'category' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:191'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordExpense($validated);

        return back()->with('status', 'Expense recorded.');
    }
}
