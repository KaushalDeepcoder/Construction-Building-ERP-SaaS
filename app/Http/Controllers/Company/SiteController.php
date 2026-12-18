<?php

namespace App\Http\Controllers\Company;

use App\Enums\SiteType;
use App\Http\Controllers\Concerns\InteractsWithSiteAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreSiteRequest;
use App\Http\Requests\Company\UpdateSiteRequest;
use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\Erp\SiteFinanceService;
use App\Services\PlanLimitService;
use App\Services\SiteService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    use InteractsWithSiteAccess;

    public function index(
        Request $request,
        TenantContext $context,
        CompanyContext $companyContext,
        SiteService $siteService
    ): View {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);

        $query = Site::query()->with(['manager', 'managers', 'customer', 'customers', 'company']);
        $this->scopeToAccessibleSites($query, 'sites.id');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhere('work_type', 'like', "%{$search}%"));
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($workType = trim((string) $request->input('work_type'))) {
            $query->where('work_type', 'like', "%{$workType}%");
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where(function ($q) use ($customerId): void {
                $q->where('customer_id', $customerId)
                    ->orWhereHas('customers', fn ($cq) => $cq->where('customers.id', $customerId));
            });
        }

        if ($supervisorId = $request->input('supervisor_id')) {
            $query->where(function ($q) use ($supervisorId): void {
                $q->where('manager_id', $supervisorId)
                    ->orWhereHas('managers', fn ($mq) => $mq->where('users.id', $supervisorId));
            });
        }

        if ($from = $request->input('start_date_from')) {
            $query->whereDate('start_date', '>=', $from);
        }

        if ($to = $request->input('start_date_to')) {
            $query->whereDate('start_date', '<=', $to);
        }

        $sortField = in_array($request->input('sort'), [
            'code', 'name', 'location', 'start_date', 'expected_end_date', 'estimated_budget', 'status', 'created_at', 'id',
        ], true)
            ? (string) $request->input('sort')
            : 'id';
        $sortDir = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50], true)
            ? (int) $request->input('per_page')
            : 15;

        $sites = $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
        $customers = $siteService->eligibleCustomers($company);
        $supervisors = $siteService->eligibleSupervisors($company);
        $siteTypes = SiteType::options();

        return view('company.sites.index', compact(
            'sites',
            'customers',
            'supervisors',
            'siteTypes',
            'sortField',
            'sortDir'
        ));
    }

    public function create(
        TenantContext $context,
        CompanyContext $companyContext,
        SiteService $siteService,
        CurrencyService $currencyService
    ): View {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $managers = $siteService->eligibleSupervisors($company);
        $customers = $siteService->eligibleCustomers($company);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $enabledCurrencies = $currencyService->enabledForCompany($company);
        $defaultCurrencyCode = $company->default_currency_code ?? ($enabledCurrencies->first()?->currency?->code ?? 'USD');
        $siteTypes = SiteType::options();

        return view('company.sites.create', compact(
            'managers',
            'customers',
            'warehouses',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'siteTypes'
        ));
    }

    public function store(
        StoreSiteRequest $request,
        TenantContext $context,
        CompanyContext $companyContext,
        PlanLimitService $limits,
        SiteService $siteService
    ): RedirectResponse {
        $tenant = $context->getTenant();
        $limits->assertCanCreateSite($tenant);

        $company = $this->resolveActiveCompany($tenant->id, $companyContext);
        $validated = $request->validated();

        $customerIds = $validated['customer_ids'] ?? [];
        $supervisorIds = $validated['supervisor_ids'] ?? [];
        unset($validated['customer_ids'], $validated['supervisor_ids']);

        $siteService->createSite($company, $validated, $customerIds, $supervisorIds);

        return redirect()->route('company.sites.index')->with('status', 'Site created successfully.');
    }

    public function show(Site $site, SiteFinanceService $finance): View
    {
        $this->abortUnlessSiteAccessible($site->id, false);
        $site->load(['company', 'customers', 'managers', 'warehouses']);
        $summary = $finance->overview([$site->id])[$site->id];
        $user = auth()->user();

        return view('company.sites.show', [
            'site' => $site,
            'summary' => $summary,
            'costHeads' => $finance->costHeads($site, $summary),
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'headTypes' => SiteBudget::HEAD_TYPES,
            'currencyCode' => $site->company?->default_currency_code ?? 'USD',
            'canEditBudgets' => $user?->hasPermission('site_budgets.edit') ?? false,
            'canDeleteBudgets' => $user?->hasPermission('site_budgets.delete') ?? false,
        ]);
    }

    public function edit(
        Site $site,
        TenantContext $context,
        CompanyContext $companyContext,
        SiteService $siteService,
        CurrencyService $currencyService
    ): View {
        $this->abortUnlessSiteAccessible($site->id, false);
        $site->load(['customers', 'managers']);
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $managers = $siteService->eligibleSupervisors($company);
        $customers = $siteService->eligibleCustomers($company);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $enabledCurrencies = $currencyService->enabledForCompany($company);
        $defaultCurrencyCode = $site->budget_currency_code
            ?? $company->default_currency_code
            ?? ($enabledCurrencies->first()?->currency?->code ?? 'USD');
        $siteTypes = SiteType::options();

        return view('company.sites.edit', compact(
            'site',
            'managers',
            'customers',
            'warehouses',
            'enabledCurrencies',
            'defaultCurrencyCode',
            'siteTypes'
        ));
    }

    public function update(
        UpdateSiteRequest $request,
        Site $site,
        TenantContext $context,
        CompanyContext $companyContext,
        SiteService $siteService
    ): RedirectResponse {
        $this->abortUnlessSiteAccessible($site->id, false);
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $validated = $request->validated();

        $customerIds = $request->has('customer_ids') ? ($validated['customer_ids'] ?? []) : null;
        $supervisorIds = $request->has('supervisor_ids') ? ($validated['supervisor_ids'] ?? []) : null;
        unset($validated['customer_ids'], $validated['supervisor_ids']);

        $siteService->updateSite($site, $company, $validated, $customerIds, $supervisorIds);

        return redirect()->route('company.sites.index')->with('status', 'Site updated successfully.');
    }

    public function destroy(Site $site, SiteService $siteService): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($site->id, false);
        if ($blocker = $siteService->deletionBlocker($site)) {
            return back()->withErrors(['site' => $blocker]);
        }

        $site->delete();

        return redirect()->route('company.sites.index')->with('status', 'Site deleted.');
    }

    private function resolveActiveCompany(int $tenantId, CompanyContext $companyContext): Company
    {
        $company = $companyContext->getCompany();
        if ($company && (int) $company->tenant_id === $tenantId) {
            return $company;
        }

        return Company::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->firstOrFail();
    }
}
