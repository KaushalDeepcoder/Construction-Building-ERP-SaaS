<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\Site;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\Erp\CashInHandService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashInHandController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        $year = (int) ($request->input('year') ?: now()->year);
        $years = range((int) now()->year + 1, max(2023, (int) now()->year - 4));

        $query = CashInHand::query()
            ->with(['user', 'site'])
            ->withSum(['transactions as cash_in_year' => fn ($q) => $q->where('type', 'in')->whereYear('transaction_date', $year)], 'amount')
            ->withSum(['transactions as cash_out_year' => fn ($q) => $q->where('type', 'out')->whereYear('transaction_date', $year)], 'amount')
            ->withMax('transactions as latest_tx_date', 'transaction_date');

        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        $totalHeld = (float) (clone $query)->sum('current_balance');
        $holders = $query->latest('id')->paginate(25)->withQueryString();
        $users = User::query()->where('is_super_admin', false)->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.cash_in_hand.index', compact(
            'holders',
            'users',
            'sites',
            'defaultCurrencyCode',
            'year',
            'years',
            'totalHeld'
        ));
    }

    public function store(Request $request, TenantContext $tenantContext, CashInHandService $service): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'amount' => ['required_without:initial_amount', 'nullable', 'numeric', 'min:0.01'],
            'initial_amount' => ['nullable', 'numeric', 'min:0'],
            'transaction_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $holder = $service->holderFor(
            (int) $validated['user_id'],
            ! empty($validated['site_id']) ? (int) $validated['site_id'] : null,
            $request->user()?->id
        );

        $amount = (float) ($validated['amount'] ?? $validated['initial_amount'] ?? 0);
        if ($amount > 0) {
            $service->record(
                $holder,
                'in',
                $amount,
                $validated['transaction_date'] ?? now()->toDateString(),
                null,
                null,
                trim((string) ($validated['description'] ?? '')) ?: 'Cash assigned',
                $request->user()?->id
            );
        }

        return back()->with('status', 'Cash assigned successfully.');
    }

    public function show(CashInHand $cashInHand, CompanyContext $companyContext): View
    {
        $cashInHand->load(['user', 'site']);
        $transactions = $cashInHand->transactions()->with('bankAccount')->latest('transaction_date')->latest('id')->paginate(20);
        $totalIn = (float) $cashInHand->transactions()->where('type', 'in')->sum('amount');
        $totalOut = (float) $cashInHand->transactions()->where('type', 'out')->sum('amount');
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.cash_in_hand.show', compact('cashInHand', 'transactions', 'totalIn', 'totalOut', 'bankAccounts', 'defaultCurrencyCode'));
    }

    public function toggleStatus(CashInHand $cashInHand): RedirectResponse
    {
        $cashInHand->update(['is_active' => ! $cashInHand->is_active]);

        return back()->with('status', 'Cash in-hand status updated.');
    }

    public function recordTransaction(
        Request $request,
        CashInHand $cashInHand,
        TenantContext $tenantContext,
        CashInHandService $service
    ): RedirectResponse {
        $tenantId = $tenantContext->getTenantId();
        $validated = $request->validate([
            'type' => ['required', Rule::in(['in', 'out'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $service->record(
            $cashInHand,
            $validated['type'],
            (float) $validated['amount'],
            $validated['transaction_date'],
            ! empty($validated['bank_account_id']) ? (int) $validated['bank_account_id'] : null,
            null,
            $validated['description'] ?? null,
            $request->user()?->id
        );

        return back()->with('status', 'Cash transaction recorded.');
    }
}
