<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function index(): View
    {
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->paginate(15);

        return view('company.bank_accounts.index', compact('bankAccounts'));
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
}
