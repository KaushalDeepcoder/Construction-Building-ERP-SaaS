<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        $accounts = Account::query()->orderBy('code')->paginate(20);

        return view('company.accounts.index', compact('accounts'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('accounts', 'code')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'opening_balance' => ['nullable', 'numeric'],
        ]);

        $bal = (float) ($validated['opening_balance'] ?? 0);
        Account::create($validated + ['opening_balance' => $bal, 'current_balance' => $bal, 'is_active' => true]);

        return back()->with('status', 'Account created.');
    }
}
