<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCompanyUserRequest;
use App\Http\Requests\Company\UpdateCompanyUserRequest;
use App\Models\Company;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Authorization\PermissionService;
use App\Services\Company\CompanyUserService;
use App\Services\CompanyContext;
use App\Services\PlanLimitService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly CompanyUserService $userService,
        private readonly PermissionService $permissionService,
    ) {
    }

    public function index(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): View
    {
        Gate::authorize('viewAny', User::class);

        $company = $companyContext->getCompany();
        $tenant = $tenantContext->getTenant();

        $query = User::query()
            ->where('is_super_admin', false)
            ->where(function ($q) use ($company, $tenant): void {
                $q->whereHas('companies', fn ($cq) => $cq->where('companies.id', $company->id))
                    ->orWhere(function ($legacy) use ($tenant, $company): void {
                        $legacy->where('tenant_id', $tenant->id)
                            ->whereDoesntHave('companies', fn ($cq) => $cq->where('companies.tenant_id', $tenant->id));
                        if (! $company->is_default) {
                            $legacy->whereRaw('1 = 0');
                        }
                    });
            })
            ->with([
                'roles' => fn ($q) => $q->wherePivot('company_id', $company->id),
                'assignedSites' => fn ($q) => $q->wherePivot('company_id', $company->id),
                'assignedWarehouses' => fn ($q) => $q->wherePivot('company_id', $company->id),
            ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('company.users.index', compact('users', 'company'));
    }

    public function create(TenantContext $tenantContext, CompanyContext $companyContext): View
    {
        Gate::authorize('create', User::class);

        $company = $companyContext->getCompany();
        $tenant = $tenantContext->getTenant();

        $roles = Role::query()->forCompany($company->id)->active()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get(['id', 'name', 'code']);
        $warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
        $companies = Company::withoutTenantScope()->where('tenant_id', $tenant->id)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']);

        return view('company.users.create', compact('roles', 'sites', 'warehouses', 'companies', 'company'));
    }

    public function store(
        StoreCompanyUserRequest $request,
        TenantContext $tenantContext,
        CompanyContext $companyContext,
        PlanLimitService $limitService
    ): RedirectResponse {
        $tenant = $tenantContext->getTenant();
        $company = $companyContext->getCompany();
        $limitService->assertCanCreateUser($tenant);

        $user = $this->userService->createUser($tenant, $company, $request->user(), $request->validated());

        return redirect()
            ->route('company.users.index')
            ->with('status', 'Company user created successfully.');
    }

    public function show(User $user, TenantContext $tenantContext, CompanyContext $companyContext): View
    {
        Gate::authorize('view', $user);

        $company = $companyContext->getCompany();
        $tenant = $tenantContext->getTenant();

        $userRoles = $user->roles()->wherePivot('company_id', $company->id)->get();
        $assignedSites = $user->assignedSites()->wherePivot('company_id', $company->id)->get();
        $assignedWarehouses = $user->assignedWarehouses()->wherePivot('company_id', $company->id)->get();
        $effectivePermissions = $this->permissionService->getEffectivePermissions($user, $company, $tenant);

        return view('company.users.show', compact(
            'user',
            'company',
            'userRoles',
            'assignedSites',
            'assignedWarehouses',
            'effectivePermissions'
        ));
    }

    public function edit(User $user, TenantContext $tenantContext, CompanyContext $companyContext): View
    {
        Gate::authorize('update', $user);

        $company = $companyContext->getCompany();
        $tenant = $tenantContext->getTenant();

        $roles = Role::query()->forCompany($company->id)->active()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get(['id', 'name', 'code']);
        $warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
        $companies = Company::withoutTenantScope()->where('tenant_id', $tenant->id)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']);

        $selectedRoleIds = $user->roles()->wherePivot('company_id', $company->id)->pluck('roles.id')->all();
        $selectedSiteIds = $user->assignedSites()->wherePivot('company_id', $company->id)->pluck('sites.id')->all();
        $selectedWarehouseIds = $user->assignedWarehouses()->wherePivot('company_id', $company->id)->pluck('warehouses.id')->all();
        $selectedCompanyIds = $user->companies()->where('companies.tenant_id', $tenant->id)->pluck('companies.id')->all();

        return view('company.users.edit', compact(
            'user',
            'company',
            'roles',
            'sites',
            'warehouses',
            'companies',
            'selectedRoleIds',
            'selectedSiteIds',
            'selectedWarehouseIds',
            'selectedCompanyIds'
        ));
    }

    public function update(
        UpdateCompanyUserRequest $request,
        User $user,
        TenantContext $tenantContext,
        CompanyContext $companyContext
    ): RedirectResponse {
        $this->userService->updateUser(
            $user,
            $tenantContext->getTenant(),
            $companyContext->getCompany(),
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('company.users.index')
            ->with('status', 'Company user updated successfully.');
    }

    public function toggleStatus(
        Request $request,
        User $user,
        TenantContext $tenantContext,
        CompanyContext $companyContext
    ): RedirectResponse {
        Gate::authorize('update', $user);

        $this->userService->toggleStatus($user, $tenantContext->getTenant(), $companyContext->getCompany(), $request->user());

        return back()->with('status', 'User status updated.');
    }

    public function destroy(User $user, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->userService->removeMembership($user, $tenantContext->getTenant(), $companyContext->getCompany());

        return redirect()
            ->route('company.users.index')
            ->with('status', 'User removed from company.');
    }
}
