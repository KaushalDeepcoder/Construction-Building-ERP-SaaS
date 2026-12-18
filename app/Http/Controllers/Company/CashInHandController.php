<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Concerns\InteractsWithSiteAccess;
use App\Http\Controllers\Concerns\ValidatesCompanyRecords;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\Site;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\Erp\CashInHandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashInHandController extends Controller
{
    use InteractsWithSiteAccess, ValidatesCompanyRecords;

    public function index(Request $request, CompanyContext $companyContext, CashInHandService $service): View
    {
        $year = (int) ($request->input('year') ?: now()->year);
        $years = range((int) now()->year + 1, max(2023, (int) now()->year - 4));

        $query = CashInHand::query()
            ->with(['user', 'site'])
            ->withMax('transactions as latest_tx_date', 'transaction_date');
        $this->scopeToAccessibleSites($query);

        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        $totalHeld = (float) (clone $query)->sum('current_balance');
        $holders = $query->latest('id')->paginate(25)->withQueryString();
        $totals = $service->holderTotals($holders->pluck('id')->all(), "{$year}-01-01", "{$year}-12-31");

        return view('company.cash_in_hand.index', [
            'holders' => $holders,
            'totals' => $totals,
            'users' => $this->companyUsers(),
            'sites' => $this->accessibleSites(),
            'bankAccounts' => BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get(),
            'defaultCurrencyCode' => $companyContext->getCompany()?->default_currency_code ?? 'USD',
            'year' => $year,
            'years' => $years,
            'totalHeld' => $totalHeld,
        ]);
    }

    public function store(Request $request, CashInHandService $service): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', $this->companyMemberExists()],
            'site_id' => ['required', $this->companyExists('sites')],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'bank_account_id' => ['nullable', $this->companyExists('bank_accounts')],
            'transaction_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $siteId = (int) $validated['site_id'];
        $this->assertSiteSelectable($siteId);
        $this->assertUserAssignedToSite((int) $validated['user_id'], $siteId);

        $holder = $service->holderFor((int) $validated['user_id'], $siteId, $request->user()?->id);
        if (! $holder->is_active) {
            throw ValidationException::withMessages(['user_id' => 'This cash holder is inactive. Activate it before giving more cash.']);
        }

        $service->allocate(
            $holder,
            (float) $validated['amount'],
            $validated['transaction_date'] ?? now()->toDateString(),
            $this->bankId($validated),
            trim((string) ($validated['description'] ?? '')) ?: null,
            $request->user()?->id
        );

        return back()->with('status', 'Cash given successfully.');
    }

    public function show(Request $request, CashInHand $cashInHand, CompanyContext $companyContext, CashInHandService $service): View
    {
        $this->abortUnlessSiteAccessible($cashInHand->site_id);
        $filters = $this->dateFilters($request);
        $cashInHand->load(['user', 'site']);

        return view('company.cash_in_hand.show', [
            'cashInHand' => $cashInHand,
            'statement' => $service->statement([$cashInHand->id], $filters['date_from'], $filters['date_to']),
            'lifetime' => $service->holderTotals([$cashInHand->id])[$cashInHand->id],
            'filters' => $filters,
            'bankAccounts' => BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get(),
            'defaultCurrencyCode' => $companyContext->getCompany()?->default_currency_code ?? 'USD',
        ]);
    }

    /**
     * User-wise or site-wise cash statement across every matching holder.
     */
    public function statement(Request $request, CompanyContext $companyContext, CashInHandService $service): View
    {
        $filters = $this->dateFilters($request) + $request->validate([
            'user_id' => ['nullable', 'integer'],
            'site_id' => ['nullable', 'integer'],
        ]);

        $holderQuery = $this->scopeToAccessibleSites(CashInHand::query());
        if (! empty($filters['site_id'])) {
            $holderQuery->where('site_id', $filters['site_id']);
        }
        if (! empty($filters['user_id'])) {
            $holderQuery->where('user_id', $filters['user_id']);
        }

        $hasFilter = ! empty($filters['site_id']) || ! empty($filters['user_id']);
        $holderIds = $hasFilter ? $holderQuery->pluck('id')->map(fn ($id) => (int) $id)->all() : [];

        return view('company.cash_in_hand.statement', [
            'statement' => $hasFilter ? $service->statement($holderIds, $filters['date_from'], $filters['date_to']) : null,
            'filters' => $filters,
            'users' => $this->companyUsers(),
            'sites' => $this->accessibleSites(),
            'defaultCurrencyCode' => $companyContext->getCompany()?->default_currency_code ?? 'USD',
        ]);
    }

    public function toggleStatus(CashInHand $cashInHand): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($cashInHand->site_id);
        $cashInHand->update(['is_active' => ! $cashInHand->is_active]);

        return back()->with('status', 'Cash in-hand status updated.');
    }

    public function recordTransaction(Request $request, CashInHand $cashInHand, CashInHandService $service): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($cashInHand->site_id);
        $validated = $request->validate([
            'action' => ['required', Rule::in(['allocate', 'return'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'bank_account_id' => ['nullable', $this->companyExists('bank_accounts')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $description = trim((string) ($validated['description'] ?? '')) ?: null;
        if ($validated['action'] === 'allocate') {
            if (! $cashInHand->is_active) {
                throw ValidationException::withMessages(['action' => 'This cash holder is inactive. Activate it before giving more cash.']);
            }
            $service->allocate($cashInHand, (float) $validated['amount'], $validated['transaction_date'], $this->bankId($validated), $description, $request->user()?->id);
            $message = 'Cash given.';
        } else {
            $service->returnCash($cashInHand, (float) $validated['amount'], $validated['transaction_date'], $this->bankId($validated), $description, $request->user()?->id);
            $message = 'Cash return recorded.';
        }

        return back()->with('status', $message);
    }

    /**
     * @return array{date_from: ?string, date_to: ?string}
     */
    private function dateFilters(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function bankId(array $validated): ?int
    {
        if (empty($validated['bank_account_id'])) {
            return null;
        }
        if (! BankAccount::query()->whereKey($validated['bank_account_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['bank_account_id' => 'Select an active bank account.']);
        }

        return (int) $validated['bank_account_id'];
    }

    private function assertUserAssignedToSite(int $userId, int $siteId): void
    {
        $user = User::query()->find($userId);
        $site = Site::query()->find($siteId);
        if (! $user || ! $site || ! $this->siteAccess()->canAccess($user, $site, $this->activeCompany())) {
            throw ValidationException::withMessages(['user_id' => 'This user is not assigned to the selected site.']);
        }
    }
}
