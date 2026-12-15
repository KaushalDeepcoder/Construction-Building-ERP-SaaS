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
            && ($user->hasRole(['company-admin', 'tenant_admin']) || $user->belongsToCompany($company->id));
    }

    public function create(User $user): bool
    {
        return ! $user->isSuperAdmin() && ($user->hasRole(['company-admin', 'tenant_admin']) || $user->hasPermission('companies.create'));
    }

    public function update(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && ($user->hasRole(['company-admin', 'tenant_admin']) || $user->hasAnyPermission(['settings.edit', 'companies.edit']));
    }

    public function delete(User $user, Company $company): bool
    {
        $tenantId = app(TenantContext::class)->getTenantId();

        return $tenantId !== null
            && (int) $company->tenant_id === $tenantId
            && ! $company->is_default
            && ($user->hasRole(['company-admin', 'tenant_admin']) || $user->hasPermission('companies.delete'));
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
