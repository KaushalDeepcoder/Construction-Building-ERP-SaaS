<?php

namespace App\Services\Authorization;

use App\Enums\RoleStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function __construct(
        private readonly PermissionCatalogService $catalog,
        private readonly PermissionService $permissionService,
    ) {
    }

    /**
     * Seed default company roles (Company Admin + operational role templates) with permissions.
     */
    public function seedDefaultCompanyRoles(Company $company, ?int $createdBy = null): Role
    {
        $permissions = $this->catalog->sync()->keyBy('slug');
        $allPermissionIds = $permissions->pluck('id')->all();
        $adminRole = null;

        foreach (PermissionCatalogService::defaultRoleTemplates() as $template) {
            $role = Role::query()->updateOrCreate(
                [
                    'company_id' => $company->id,
                    'slug' => $template['slug'],
                ],
                [
                    'tenant_id' => $company->tenant_id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'is_system' => $template['is_system'],
                    'status' => RoleStatus::Active->value,
                    'created_by' => $createdBy,
                ]
            );

            $permissionIds = $template['permissions'] === '*'
                ? $allPermissionIds
                : collect($template['permissions'])
                    ->map(fn (string $slug) => $permissions->get($slug)?->id)
                    ->filter()
                    ->values()
                    ->all();

            if (! empty($permissionIds)) {
                $syncData = collect($permissionIds)
                    ->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])
                    ->all();
                $role->permissions()->syncWithoutDetaching($syncData);
            }

            if ($template['slug'] === 'company-admin') {
                $adminRole = $role;
            }
        }

        return $adminRole ?? Role::query()->where('company_id', $company->id)->firstOrFail();
    }

    /**
     * @param  array{name: string, description?: ?string, status?: string, permission_ids?: list<int>}  $data
     */
    public function createRole(Company $company, User $actor, array $data): Role
    {
        $permissionIds = array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])));
        $tenant = $company->tenant;

        if (! $this->permissionService->canAssignPermissions($actor, $permissionIds, $company, $tenant)) {
            throw ValidationException::withMessages([
                'permissions' => 'You cannot assign permissions beyond your own authority or subscription plan.',
            ]);
        }

        return DB::transaction(function () use ($company, $actor, $data, $permissionIds): Role {
            $slug = $this->generateUniqueSlug($company->id, $data['name']);

            $role = Role::create([
                'tenant_id' => $company->tenant_id,
                'company_id' => $company->id,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'is_system' => false,
                'status' => $data['status'] ?? RoleStatus::Active->value,
                'created_by' => $actor->id,
            ]);

            if (! empty($permissionIds)) {
                $syncData = collect($permissionIds)
                    ->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])
                    ->all();
                $role->permissions()->sync($syncData);
            }

            AuditLog::create([
                'tenant_id' => $company->tenant_id,
                'user_id' => $actor->id,
                'event' => 'role.created',
                'auditable_type' => Role::class,
                'auditable_id' => $role->id,
                'new_values' => ['company_id' => $company->id, 'name' => $role->name, 'slug' => $role->slug],
            ]);

            return $role;
        });
    }

    /**
     * @param  array{name: string, description?: ?string, status?: string, permission_ids?: list<int>}  $data
     */
    public function updateRole(Role $role, Company $company, User $actor, array $data): Role
    {
        if ($role->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        $permissionIds = array_key_exists('permission_ids', $data)
            ? array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])))
            : null;

        if ($permissionIds !== null && ! $this->permissionService->canAssignPermissions($actor, $permissionIds, $company, $company->tenant)) {
            throw ValidationException::withMessages([
                'permissions' => 'You cannot assign permissions beyond your own authority or subscription plan.',
            ]);
        }

        return DB::transaction(function () use ($role, $company, $actor, $data, $permissionIds): Role {
            $updates = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ];

            if (! $role->is_system && isset($data['status'])) {
                $updates['status'] = $data['status'];
            }

            $role->update($updates);

            if ($permissionIds !== null) {
                $syncData = collect($permissionIds)
                    ->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])
                    ->all();
                $role->permissions()->sync($syncData);
            }

            $this->permissionService->invalidateRoleCache($role);

            AuditLog::create([
                'tenant_id' => $company->tenant_id,
                'user_id' => $actor->id,
                'event' => 'role.updated',
                'auditable_type' => Role::class,
                'auditable_id' => $role->id,
                'new_values' => ['name' => $role->name, 'status' => $role->status?->value ?? $role->status],
            ]);

            return $role->fresh(['permissions']);
        });
    }

    /**
     * @param  list<int>  $permissionIds
     */
    public function syncPermissions(Role $role, Company $company, User $actor, array $permissionIds): Role
    {
        if ($role->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        $cleanIds = array_values(array_unique(array_map('intval', $permissionIds)));

        if (! $this->permissionService->canAssignPermissions($actor, $cleanIds, $company, $company->tenant)) {
            throw ValidationException::withMessages([
                'permissions' => 'You cannot assign permissions beyond your own authority or subscription plan.',
            ]);
        }

        $syncData = collect($cleanIds)
            ->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])
            ->all();

        $role->permissions()->sync($syncData);
        $this->permissionService->invalidateRoleCache($role);

        AuditLog::create([
            'tenant_id' => $company->tenant_id,
            'user_id' => $actor->id,
            'event' => 'role.permissions_updated',
            'auditable_type' => Role::class,
            'auditable_id' => $role->id,
            'new_values' => ['permission_count' => count($cleanIds)],
        ]);

        return $role->fresh(['permissions']);
    }

    public function duplicateRole(Role $source, Company $company, User $actor): Role
    {
        if ($source->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        $permissionIds = $source->permissions()->pluck('permissions.id')->all();

        return $this->createRole($company, $actor, [
            'name' => $source->name.' Copy',
            'description' => $source->description,
            'status' => RoleStatus::Active->value,
            'permission_ids' => $permissionIds,
        ]);
    }

    public function toggleStatus(Role $role, Company $company, User $actor): Role
    {
        if ($role->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'System roles cannot be deactivated.',
            ]);
        }

        $current = $role->status instanceof RoleStatus ? $role->status->value : (string) $role->status;
        $next = $current === RoleStatus::Active->value ? RoleStatus::Inactive->value : RoleStatus::Active->value;

        $role->update(['status' => $next]);
        $this->permissionService->invalidateRoleCache($role);

        AuditLog::create([
            'tenant_id' => $company->tenant_id,
            'user_id' => $actor->id,
            'event' => 'role.status_toggled',
            'auditable_type' => Role::class,
            'auditable_id' => $role->id,
            'new_values' => ['status' => $next],
        ]);

        return $role->fresh();
    }

    /**
     * @param  list<int>  $userIds
     */
    public function syncUsers(Role $role, Company $company, User $actor, array $userIds): void
    {
        if ($role->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        if (! $this->permissionService->canAssignRoles($actor, [$role->id], $company, $company->tenant)) {
            throw ValidationException::withMessages([
                'users' => 'You cannot assign a role containing permissions you do not hold.',
            ]);
        }

        $validUserIds = DB::table('company_user')
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereIn('user_id', array_map('intval', $userIds))
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $previousUserIds = DB::table('user_roles')
            ->where('company_id', $company->id)
            ->where('role_id', $role->id)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($role, $company, $validUserIds): void {
            DB::table('user_roles')
                ->where('company_id', $company->id)
                ->where('role_id', $role->id)
                ->delete();

            foreach ($validUserIds as $uid) {
                DB::table('user_roles')->insert([
                    'tenant_id' => $company->tenant_id,
                    'company_id' => $company->id,
                    'user_id' => $uid,
                    'role_id' => $role->id,
                    'created_at' => now(),
                ]);
            }
        });

        foreach (array_unique(array_merge($previousUserIds, $validUserIds)) as $uid) {
            $this->permissionService->invalidateUserCache($uid, $company->id);
        }
    }

    public function deleteRole(Role $role, Company $company): void
    {
        if ($role->company_id !== $company->id) {
            abort(403, 'Role does not belong to the active company.');
        }

        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'System roles cannot be deleted.',
            ]);
        }

        if ($role->users()->wherePivot('company_id', $company->id)->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Cannot delete a role that is currently assigned to users.',
            ]);
        }

        $this->permissionService->invalidateRoleCache($role);
        $role->delete();
    }

    private function generateUniqueSlug(int $companyId, string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        $counter = 1;

        while (Role::query()->where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
