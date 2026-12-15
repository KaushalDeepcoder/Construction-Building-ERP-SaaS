<?php

namespace App\Services\Company;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Authorization\PermissionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CompanyUserService
{
    public function __construct(
        private readonly PermissionService $permissionService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(Tenant $tenant, Company $company, User $actor, array $data): User
    {
        $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'] ?? [])));

        if (! $this->permissionService->canAssignRoles($actor, $roleIds, $company, $tenant)) {
            throw ValidationException::withMessages([
                'role_ids' => 'You cannot assign roles containing permissions you do not hold.',
            ]);
        }

        return DB::transaction(function () use ($tenant, $company, $actor, $data, $roleIds): User {
            $primaryRoleId = $roleIds[0] ?? null;

            $existingUser = User::withTrashed()->where('email', $data['email'])->first();

            if ($existingUser) {
                if ($existingUser->is_super_admin) {
                    throw ValidationException::withMessages([
                        'email' => 'The email has already been taken.',
                    ]);
                }

                $belongsToActiveOtherTenant = $existingUser->tenant_id !== null
                    && (int) $existingUser->tenant_id !== $tenant->id
                    && Tenant::query()->where('id', $existingUser->tenant_id)->exists();

                if ($belongsToActiveOtherTenant && ! $existingUser->trashed()) {
                    throw ValidationException::withMessages([
                        'email' => 'The email has already been taken.',
                    ]);
                }

                $alreadyInCompany = ! $existingUser->trashed()
                    && (int) $existingUser->tenant_id === $tenant->id
                    && DB::table('company_user')
                        ->where('company_id', $company->id)
                        ->where('user_id', $existingUser->id)
                        ->exists();

                if ($alreadyInCompany) {
                    throw ValidationException::withMessages([
                        'email' => 'The email has already been taken.',
                    ]);
                }

                if ($existingUser->trashed()) {
                    $existingUser->restore();
                }

                $existingUser->update([
                    'tenant_id' => $tenant->id,
                    'is_super_admin' => false,
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make((string) $data['password']),
                    'status' => $data['status'] ?? 'active',
                ]);
                $user = $existingUser;
            } else {
                $user = User::create([
                    'tenant_id' => $tenant->id,
                    'is_super_admin' => false,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make((string) $data['password']),
                    'status' => $data['status'] ?? 'active',
                ]);
            }

            $this->syncTenantAndCompanyMemberships($user, $tenant, $company, $primaryRoleId, $data['company_ids'] ?? []);
            $this->syncCompanyRoles($user, $tenant, $company, $roleIds);
            $this->syncSiteAccess($user, $tenant, $company, $data['site_ids'] ?? []);
            $this->syncWarehouseAccess($user, $tenant, $company, $data['warehouse_ids'] ?? []);

            AuditLog::create([
                'tenant_id' => $tenant->id,
                'user_id' => $actor->id,
                'event' => 'company_user.created',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => ['company_id' => $company->id, 'role_ids' => $roleIds],
            ]);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, Tenant $tenant, Company $company, User $actor, array $data): User
    {
        $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'] ?? [])));

        if ($user->id === $actor->id) {
            $currentRoleIds = DB::table('user_roles')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->pluck('role_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();
            $requestedSorted = collect($roleIds)->sort()->values()->all();

            if ($currentRoleIds !== $requestedSorted && ! $this->permissionService->canAssignRoles($actor, $roleIds, $company, $tenant)) {
                throw ValidationException::withMessages([
                    'role_ids' => 'You cannot escalate your own roles.',
                ]);
            }
        } elseif (! $this->permissionService->canAssignRoles($actor, $roleIds, $company, $tenant)) {
            throw ValidationException::withMessages([
                'role_ids' => 'You cannot assign roles containing permissions you do not hold.',
            ]);
        }

        return DB::transaction(function () use ($user, $tenant, $company, $actor, $data, $roleIds): User {
            $updates = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'],
            ];

            if (! empty($data['password'])) {
                $updates['password'] = Hash::make((string) $data['password']);
            }

            $user->update($updates);

            $primaryRoleId = $roleIds[0] ?? null;
            $this->syncTenantAndCompanyMemberships($user, $tenant, $company, $primaryRoleId, $data['company_ids'] ?? []);
            $this->syncCompanyRoles($user, $tenant, $company, $roleIds);
            $this->syncSiteAccess($user, $tenant, $company, $data['site_ids'] ?? []);
            $this->syncWarehouseAccess($user, $tenant, $company, $data['warehouse_ids'] ?? []);

            $this->permissionService->invalidateUserCache($user->id);

            AuditLog::create([
                'tenant_id' => $tenant->id,
                'user_id' => $actor->id,
                'event' => 'company_user.updated',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => ['company_id' => $company->id, 'role_ids' => $roleIds, 'status' => $data['status']],
            ]);

            return $user->fresh();
        });
    }

    public function toggleStatus(User $user, Tenant $tenant, Company $company, User $actor): User
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot deactivate your own account.',
            ]);
        }

        $next = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $next]);

        DB::table('company_user')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->update(['status' => $next, 'updated_at' => now()]);

        $this->permissionService->invalidateUserCache($user->id, $company->id);

        return $user->fresh();
    }

    public function removeMembership(User $user, Tenant $tenant, Company $company): void
    {
        DB::transaction(function () use ($user, $tenant, $company): void {
            DB::table('user_roles')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->delete();

            DB::table('site_user')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->delete();

            DB::table('warehouse_user')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->delete();

            DB::table('company_user')
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->delete();

            $remainingCompanies = DB::table('company_user')
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->exists();

            if (! $remainingCompanies && (int) $user->tenant_id === $tenant->id) {
                $user->delete();
            }
        });

        $this->permissionService->invalidateUserCache($user->id, $company->id);
    }

    /**
     * @param  list<int|string>  $companyIds
     */
    private function syncTenantAndCompanyMemberships(User $user, Tenant $tenant, Company $activeCompany, ?int $primaryRoleId, array $companyIds): void
    {
        $user->tenants()->syncWithoutDetaching([
            $tenant->id => [
                'role_id' => $primaryRoleId,
                'status' => 'active',
                'is_default' => true,
            ],
        ]);

        $authorizedCompanyIds = Company::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', array_unique(array_merge([$activeCompany->id], array_map('intval', $companyIds))))
            ->pluck('id')
            ->all();

        foreach ($authorizedCompanyIds as $cid) {
            $existing = DB::table('company_user')
                ->where('company_id', $cid)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                $updates = ['status' => 'active', 'updated_at' => now()];
                if ((int) $cid === $activeCompany->id) {
                    $updates['role_id'] = $primaryRoleId;
                }
                DB::table('company_user')->where('id', $existing->id)->update($updates);
            } else {
                DB::table('company_user')->insert([
                    'tenant_id' => $tenant->id,
                    'company_id' => $cid,
                    'user_id' => $user->id,
                    'role_id' => (int) $cid === $activeCompany->id ? $primaryRoleId : null,
                    'status' => 'active',
                    'is_default' => (int) $cid === $activeCompany->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * @param  list<int>  $roleIds
     */
    private function syncCompanyRoles(User $user, Tenant $tenant, Company $company, array $roleIds): void
    {
        DB::table('user_roles')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->delete();

        foreach ($roleIds as $roleId) {
            DB::table('user_roles')->insert([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role_id' => $roleId,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * @param  list<int|string>  $siteIds
     */
    private function syncSiteAccess(User $user, Tenant $tenant, Company $company, array $siteIds): void
    {
        DB::table('site_user')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->delete();

        $validIds = Site::withoutTenantScope()
            ->where('company_id', $company->id)
            ->whereIn('id', array_map('intval', $siteIds))
            ->pluck('id');

        foreach ($validIds as $siteId) {
            DB::table('site_user')->insert([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'site_id' => $siteId,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @param  list<int|string>  $warehouseIds
     */
    private function syncWarehouseAccess(User $user, Tenant $tenant, Company $company, array $warehouseIds): void
    {
        DB::table('warehouse_user')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->delete();

        $validIds = Warehouse::withoutTenantScope()
            ->where('company_id', $company->id)
            ->whereIn('id', array_map('intval', $warehouseIds))
            ->pluck('id');

        foreach ($validIds as $warehouseId) {
            DB::table('warehouse_user')->insert([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'warehouse_id' => $warehouseId,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
