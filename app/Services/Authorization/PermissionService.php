<?php

namespace App\Services\Authorization;

use App\Enums\RoleStatus;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    private const CACHE_TTL_SECONDS = 300;

    public function cacheKey(int $userId, int $companyId): string
    {
        return "rbac:effective:u{$userId}:c{$companyId}";
    }

    public function invalidateUserCache(int $userId, ?int $companyId = null): void
    {
        if ($companyId !== null) {
            Cache::forget($this->cacheKey($userId, $companyId));

            return;
        }

        $companyIds = DB::table('company_user')
            ->where('user_id', $userId)
            ->pluck('company_id')
            ->merge(DB::table('user_roles')->where('user_id', $userId)->whereNotNull('company_id')->pluck('company_id'))
            ->unique();

        foreach ($companyIds as $cid) {
            Cache::forget($this->cacheKey($userId, (int) $cid));
        }
    }

    public function invalidateRoleCache(Role $role): void
    {
        $userIds = DB::table('user_roles')
            ->where('role_id', $role->id)
            ->pluck('user_id')
            ->merge(DB::table('company_user')->where('role_id', $role->id)->pluck('user_id'))
            ->unique();

        foreach ($userIds as $userId) {
            $this->invalidateUserCache((int) $userId, $role->company_id);
        }
    }

    public function invalidateCompanyCache(int $companyId): void
    {
        $userIds = DB::table('company_user')
            ->where('company_id', $companyId)
            ->pluck('user_id')
            ->merge(DB::table('user_roles')->where('company_id', $companyId)->pluck('user_id'))
            ->unique();

        foreach ($userIds as $userId) {
            Cache::forget($this->cacheKey((int) $userId, $companyId));
        }
    }

    public function invalidateTenantCache(int $tenantId): void
    {
        $companyIds = Company::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->pluck('id');

        foreach ($companyIds as $companyId) {
            $this->invalidateCompanyCache((int) $companyId);
        }
    }

    /**
     * Resolve effective permission slugs for a user in the active (or given) company.
     *
     * @return Collection<int, string>
     */
    public function getEffectivePermissions(User $user, ?Company $company = null, ?Tenant $tenant = null): Collection
    {
        if ($user->isSuperAdmin() || ! $user->isActive()) {
            return collect();
        }

        [$company, $tenant] = $this->resolveScope($user, $company, $tenant);

        if (! $company || ! $tenant || $company->tenant_id !== $tenant->id) {
            return $this->computeLegacyTenantPermissions($user, $tenant);
        }

        return Cache::remember(
            $this->cacheKey($user->id, $company->id),
            self::CACHE_TTL_SECONDS,
            fn () => $this->computeEffectivePermissions($user, $company, $tenant)
        );
    }

    public function hasPermission(User $user, string $permissionSlug, ?Company $company = null, ?Tenant $tenant = null): bool
    {
        return $this->getEffectivePermissions($user, $company, $tenant)->contains($permissionSlug);
    }

    /**
     * @param  list<string>  $permissionSlugs
     */
    public function hasAnyPermission(User $user, array $permissionSlugs, ?Company $company = null, ?Tenant $tenant = null): bool
    {
        $effective = $this->getEffectivePermissions($user, $company, $tenant);

        foreach ($permissionSlugs as $slug) {
            if ($effective->contains($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string|list<string>  $roleSlugs
     */
    public function hasRole(User $user, string|array $roleSlugs, ?Company $company = null): bool
    {
        if ($user->isSuperAdmin() || ! $user->isActive()) {
            return false;
        }

        [$company, $tenant] = $this->resolveScope($user, $company, null);
        $slugs = is_array($roleSlugs) ? $roleSlugs : [$roleSlugs];

        if (! $company) {
            return $user->roles()->whereIn('slug', $slugs)->exists();
        }

        $activeRoleIds = $this->resolveUserRoleIdsInCompany($user, $company);
        if ($activeRoleIds->isEmpty()) {
            return false;
        }

        return Role::query()
            ->whereIn('id', $activeRoleIds)
            ->where(function ($q) use ($company): void {
                $q->where('company_id', $company->id)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('company_id')->where('tenant_id', $company->tenant_id));
            })
            ->where('status', RoleStatus::Active->value)
            ->whereIn('slug', $slugs)
            ->exists();
    }

    /**
     * Prevent privilege escalation when assigning permissions to a role.
     *
     * @param  list<int>  $permissionIds
     */
    public function canAssignPermissions(User $actor, array $permissionIds, Company $company, Tenant $tenant): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        if (empty($permissionIds)) {
            return true;
        }

        $requestedSlugs = Permission::query()
            ->whereIn('id', $permissionIds)
            ->where('scope', 'tenant')
            ->get(['id', 'module', 'slug']);

        if ($requestedSlugs->count() !== count(array_unique($permissionIds))) {
            return false;
        }

        $actorPermissions = $this->getEffectivePermissions($actor, $company, $tenant);

        foreach ($requestedSlugs as $perm) {
            if (! $actorPermissions->contains($perm->slug)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Prevent privilege escalation when assigning roles to a user.
     *
     * @param  list<int>  $roleIds
     */
    public function canAssignRoles(User $actor, array $roleIds, Company $company, Tenant $tenant): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        $uniqueRoleIds = array_values(array_unique(array_map('intval', $roleIds)));
        if (empty($uniqueRoleIds)) {
            return true;
        }

        $roles = Role::query()
            ->with('permissions:id,slug,module')
            ->where('company_id', $company->id)
            ->where('status', RoleStatus::Active->value)
            ->whereIn('id', $uniqueRoleIds)
            ->get();

        if ($roles->count() !== count($uniqueRoleIds)) {
            return false;
        }

        $actorPermissions = $this->getEffectivePermissions($actor, $company, $tenant);

        foreach ($roles as $role) {
            foreach ($role->permissions as $perm) {
                if (! $actorPermissions->contains($perm->slug)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array{0: ?Company, 1: ?Tenant}
     */
    private function resolveScope(User $user, ?Company $company, ?Tenant $tenant): array
    {
        $tenant = $tenant ?? app(TenantContext::class)->getTenant();
        if (! $tenant) {
            $tenant = $user->activeTenants()->orderByDesc('tenant_user.is_default')->first() ?? $user->tenant;
        }

        $company = $company ?? app(CompanyContext::class)->getCompany();
        if (! $company && $tenant) {
            $company = $user->activeCompanies($tenant->id)->orderByDesc('company_user.is_default')->first()
                ?? $tenant->defaultCompany()->first();
        }

        return [$company, $tenant];
    }

    /**
     * Fallback for unit/schema tests that attach roles to a tenant without provisioning a Company.
     *
     * @return Collection<int, string>
     */
    private function computeLegacyTenantPermissions(User $user, ?Tenant $tenant): Collection
    {
        if (! $tenant) {
            return collect();
        }

        return Permission::query()
            ->select('permissions.slug')
            ->join('role_permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
            ->join('user_roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->where('roles.tenant_id', $tenant->id)
            ->where('roles.status', RoleStatus::Active->value)
            ->where('permissions.scope', 'tenant')
            ->distinct()
            ->pluck('slug')
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function computeEffectivePermissions(User $user, Company $company, Tenant $tenant): Collection
    {
        if (! $this->hasActiveMembership($user, $company, $tenant)) {
            return collect();
        }

        $subscription = $tenant->latestSubscription()->first();
        if (! $subscription || ! $subscription->isUsable()) {
            return collect();
        }

        $roleIds = $this->resolveUserRoleIdsInCompany($user, $company);
        if ($roleIds->isEmpty()) {
            return collect();
        }

        $isSystemCompanyAdmin = Role::query()
            ->whereIn('id', $roleIds)
            ->whereIn('slug', ['company-admin', 'tenant_admin'])
            ->where('is_system', true)
            ->where('status', RoleStatus::Active->value)
            ->exists();

        if ($isSystemCompanyAdmin) {
            $catalogSlugs = collect(PermissionCatalogService::definitions())
                ->flatMap(fn (array $meta, string $module) => collect($meta['actions'])->map(fn (string $action) => "{$module}.{$action}"));

            $dbSlugs = Permission::query()
                ->where('scope', 'tenant')
                ->pluck('slug');

            return $catalogSlugs->merge($dbSlugs)->unique()->values();
        }

        return Permission::query()
            ->select(['permissions.slug'])
            ->join('role_permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
            ->whereIn('roles.id', $roleIds)
            ->where(function ($q) use ($company): void {
                $q->where('roles.company_id', $company->id)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('roles.company_id')->where('roles.tenant_id', $company->tenant_id));
            })
            ->where('roles.status', RoleStatus::Active->value)
            ->where('permissions.scope', 'tenant')
            ->distinct()
            ->pluck('slug')
            ->values();
    }

    private function hasActiveMembership(User $user, Company $company, Tenant $tenant): bool
    {
        $hasCompanyMembership = DB::table('company_user')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        if ($hasCompanyMembership) {
            return true;
        }

        $hasAnyCompanyMembershipInTenant = DB::table('company_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($hasAnyCompanyMembershipInTenant) {
            return false;
        }

        return DB::table('tenant_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists()
            || ($user->tenant_id === $tenant->id && $company->is_default);
    }

    /**
     * @return Collection<int, int>
     */
    private function resolveUserRoleIdsInCompany(User $user, Company $company): Collection
    {
        $multiRoleIds = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where(function ($q) use ($company): void {
                $q->where('company_id', $company->id)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('company_id')->where('tenant_id', $company->tenant_id));
            })
            ->pluck('role_id');

        $membershipRoleId = DB::table('company_user')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->value('role_id');

        $tenantRoleId = DB::table('tenant_user')
            ->where('tenant_id', $company->tenant_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->value('role_id');

        return $multiRoleIds
            ->when($membershipRoleId !== null, fn (Collection $c) => $c->push((int) $membershipRoleId))
            ->when($tenantRoleId !== null, fn (Collection $c) => $c->push((int) $tenantRoleId))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();
    }
}
