<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use App\Services\TenantContext;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->isActive();
    }

    public function view(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && ($user->hasRole('tenant_admin') || $user->belongsToCompany($company->id));
    }

    public function create(User $user): bool
    {
        return ! $user->isSuperAdmin() && $user->hasRole('tenant_admin');
    }

    public function update(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && ($user->hasRole('tenant_admin') || $user->hasPermission('settings.update'));
    }

    public function delete(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && ! $company->is_default
            && $user->hasRole('tenant_admin');
    }

    public function switch(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && $company->isActive()
            && $user->belongsToCompany($company->id);
    }
}
