<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class SiteAccessService
{
    public function queryFor(User $user, Company $company): Builder
    {
        $query = Site::query()
            ->where('tenant_id', $company->tenant_id)
            ->where(fn (Builder $q) => $q->where('company_id', $company->id)->orWhereNull('company_id'));

        if (! $this->isCompanyAdmin($user)) {
            $query->whereIn('sites.id', $user->assignedSites()
                ->wherePivot('company_id', $company->id)
                ->select('sites.id'));
        }

        return $query;
    }

    public function canAccess(User $user, Site $site, Company $company): bool
    {
        $belongsToCompany = $site->company_id === null || (int) $site->company_id === (int) $company->id;
        if (! $belongsToCompany || (int) $site->tenant_id !== (int) $company->tenant_id) {
            return false;
        }

        if ($this->isCompanyAdmin($user)) {
            return true;
        }

        return $user->assignedSites()->where('sites.id', $site->id)->wherePivot('company_id', $company->id)->exists();
    }

    public function assertCanAccess(User $user, Site $site, Company $company): void
    {
        if (! $this->canAccess($user, $site, $company)) {
            throw ValidationException::withMessages(['site_id' => 'You are not assigned to this site.']);
        }
    }

    private function isCompanyAdmin(User $user): bool
    {
        return $user->hasRole(['company-admin', 'tenant_admin']);
    }
}
