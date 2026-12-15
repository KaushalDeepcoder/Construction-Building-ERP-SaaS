<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreRoleRequest;
use App\Http\Requests\Company\SyncRolePermissionsRequest;
use App\Http\Requests\Company\UpdateRoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\PermissionCatalogService;
use App\Services\Authorization\RoleService;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
        private readonly PermissionCatalogService $catalogService,
    ) {
    }

    public function index(Request $request, CompanyContext $companyContext): View
    {
        Gate::authorize('viewAny', Role::class);

        $company = $companyContext->getCompany();
        $query = Role::query()
            ->forCompany($company->id)
            ->withCount([
                'permissions',
                'users' => fn ($q) => $q->where('user_roles.company_id', $company->id),
            ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $roles = $query->orderByDesc('is_system')->orderBy('name')->paginate(15)->withQueryString();

        return view('company.roles.index', compact('roles', 'company'));
    }

    public function create(CompanyContext $companyContext, TenantContext $tenantContext): View
    {
        Gate::authorize('create', Role::class);

        $company = $companyContext->getCompany();
        $groupedPermissions = $this->catalogService->groupedPermissions($this->subscribedModules($tenantContext));

        return view('company.roles.create', compact('company', 'groupedPermissions'));
    }

    public function store(StoreRoleRequest $request, CompanyContext $companyContext): RedirectResponse
    {
        $company = $companyContext->getCompany();
        $validated = $request->validated();

        $role = $this->roleService->createRole($company, $request->user(), [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? 'active',
            'permission_ids' => $validated['permissions'] ?? [],
        ]);

        return redirect()
            ->route('company.roles.show', $role)
            ->with('status', 'Role created successfully.');
    }

    public function show(Role $role, CompanyContext $companyContext, TenantContext $tenantContext): View
    {
        Gate::authorize('view', $role);

        $company = $companyContext->getCompany();
        $role->load('permissions');
        $groupedPermissions = $this->catalogService->groupedPermissions($this->subscribedModules($tenantContext));

        $companyUsers = User::query()
            ->where('is_super_admin', false)
            ->whereHas('companies', fn ($q) => $q->where('companies.id', $company->id)->where('company_user.status', 'active'))
            ->orderBy('name')
            ->get();

        $assignedUserIds = $role->users()
            ->wherePivot('company_id', $company->id)
            ->pluck('users.id')
            ->all();

        return view('company.roles.show', compact('role', 'company', 'groupedPermissions', 'companyUsers', 'assignedUserIds'));
    }

    public function edit(Role $role, CompanyContext $companyContext, TenantContext $tenantContext): View
    {
        Gate::authorize('update', $role);

        $company = $companyContext->getCompany();
        $role->load('permissions');
        $groupedPermissions = $this->catalogService->groupedPermissions($this->subscribedModules($tenantContext));

        return view('company.roles.edit', compact('role', 'company', 'groupedPermissions'));
    }

    public function update(UpdateRoleRequest $request, Role $role, CompanyContext $companyContext): RedirectResponse
    {
        $company = $companyContext->getCompany();
        $validated = $request->validated();

        $this->roleService->updateRole($role, $company, $request->user(), [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? null,
            'permission_ids' => $validated['permissions'] ?? null,
        ]);

        return redirect()
            ->route('company.roles.show', $role)
            ->with('status', 'Role updated successfully.');
    }

    public function permissions(Role $role, CompanyContext $companyContext, TenantContext $tenantContext): View
    {
        Gate::authorize('assignPermissions', $role);

        $company = $companyContext->getCompany();
        $role->load('permissions');
        $groupedPermissions = $this->catalogService->groupedPermissions($this->subscribedModules($tenantContext));

        return view('company.roles.permissions', compact('role', 'company', 'groupedPermissions'));
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role, CompanyContext $companyContext): RedirectResponse
    {
        $company = $companyContext->getCompany();
        $this->roleService->syncPermissions($role, $company, $request->user(), $request->validated()['permissions'] ?? []);

        return redirect()
            ->route('company.roles.permissions', $role)
            ->with('status', 'Role permissions updated and applied immediately.');
    }

    public function syncUsers(Request $request, Role $role, CompanyContext $companyContext): RedirectResponse
    {
        Gate::authorize('update', $role);

        $validated = $request->validate([
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $this->roleService->syncUsers($role, $companyContext->getCompany(), $request->user(), $validated['user_ids'] ?? []);

        return back()->with('status', 'Role users updated successfully.');
    }

    public function duplicate(Request $request, Role $role, CompanyContext $companyContext): RedirectResponse
    {
        Gate::authorize('create', Role::class);
        Gate::authorize('view', $role);

        $copy = $this->roleService->duplicateRole($role, $companyContext->getCompany(), $request->user());

        return redirect()
            ->route('company.roles.edit', $copy)
            ->with('status', 'Role duplicated successfully.');
    }

    public function toggleStatus(Request $request, Role $role, CompanyContext $companyContext): RedirectResponse
    {
        Gate::authorize('update', $role);

        $this->roleService->toggleStatus($role, $companyContext->getCompany(), $request->user());

        return back()->with('status', 'Role status updated.');
    }

    public function destroy(Role $role, CompanyContext $companyContext): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $this->roleService->deleteRole($role, $companyContext->getCompany());

        return redirect()
            ->route('company.roles.index')
            ->with('status', 'Role deleted successfully.');
    }

    private function subscribedModules(TenantContext $tenantContext): ?\Illuminate\Support\Collection
    {
        return null;
    }
}
