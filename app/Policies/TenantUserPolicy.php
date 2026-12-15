<?php

namespace App\Policies;

use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantContext;

class TenantUserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return ! $authUser->isSuperAdmin() && $authUser->hasPermission('users.view');
    }

    public function view(User $authUser, User $targetUser): bool
    {
        return ! $targetUser->isSuperAdmin()
            && $authUser->hasPermission('users.view')
            && $this->sharesActiveScope($targetUser);
    }

    public function create(User $authUser): bool
    {
        return ! $authUser->isSuperAdmin() && $authUser->hasPermission('users.create');
    }

    public function update(User $authUser, User $targetUser): bool
    {
        return ! $targetUser->isSuperAdmin()
            && $authUser->hasPermission('users.edit')
            && $this->sharesActiveScope($targetUser);
    }

    public function delete(User $authUser, User $targetUser): bool
    {
        return $authUser->id !== $targetUser->id
            && ! $targetUser->isSuperAdmin()
            && $authUser->hasPermission('users.delete')
            && $this->sharesActiveScope($targetUser);
    }

    private function sharesActiveScope(User $targetUser): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();

        if ($companyId !== null && $targetUser->companies()->where('companies.id', $companyId)->exists()) {
            return true;
        }

        if ($tenantId === null) {
            return false;
        }

        return (int) $targetUser->tenant_id === $tenantId
            || $targetUser->tenants()->where('tenants.id', $tenantId)->exists();
    }
}
