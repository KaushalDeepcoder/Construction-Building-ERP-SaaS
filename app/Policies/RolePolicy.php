<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContext;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->hasPermission('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $this->belongsToActiveCompany($role) && $user->hasPermission('roles.view');
    }

    public function create(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->hasPermission('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->belongsToActiveCompany($role) && $user->hasPermission('roles.edit');
    }

    public function assignPermissions(User $user, Role $role): bool
    {
        return $this->belongsToActiveCompany($role) && $user->hasPermission('roles.assign_permissions');
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->belongsToActiveCompany($role)
            && ! $role->is_system
            && $user->hasPermission('roles.delete');
    }

    private function belongsToActiveCompany(Role $role): bool
    {
        $companyId = app(CompanyContext::class)->getCompanyId();

        return $companyId !== null && (int) $role->company_id === $companyId;
    }
}
