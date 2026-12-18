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
            ->withoutGlobalScope('company')
            ->where('tenant_id', $company->tenant_id)
            ->where('company_id', $company->id);

        if (! $this->isCompanyAdmin($user)) {
            $query->whereIn('sites.id', $user->assignedSites()
                ->wherePivot('company_id', $company->id)
                ->select('sites.id'));
        }

        return $query;
    }

    /**
     * Site IDs the user may work with, or null when the user is a company admin (all company sites).
     *
     * @return list<int>|null
     */
    public function permittedSiteIds(User $user, Company $company): ?array
    {
        if ($this->isCompanyAdmin($user)) {
            return null;
        }

        return $this->queryFor($user, $company)->pluck('sites.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Limit a query on a site-linked table to the user's permitted sites.
     */
    public function scopeQuery(Builder $query, User $user, Company $company, string $column = 'site_id', bool $includeUnassigned = false): Builder
    {
        $siteIds = $this->permittedSiteIds($user, $company);
        if ($siteIds === null) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($column, $siteIds, $includeUnassigned): void {
            $q->whereIn($column, $siteIds);
            if ($includeUnassigned) {
                $q->orWhereNull($column);
            }
        });
    }

    public function canAccess(User $user, Site $site, Company $company): bool
    {
        if ((int) $site->company_id !== (int) $company->id || (int) $site->tenant_id !== (int) $company->tenant_id) {
            return false;
        }

        if ($this->isCompanyAdmin($user)) {
            return true;
        }

        return $user->assignedSites()->where('sites.id', $site->id)->wherePivot('company_id', $company->id)->exists();
    }

    public function canAccessSiteId(User $user, ?int $siteId, Company $company, bool $allowNull = false): bool
    {
        if (! $siteId) {
            return $allowNull;
        }

        $site = Site::query()->withoutGlobalScope('company')->find($siteId);

        return $site !== null && $this->canAccess($user, $site, $company);
    }

    public function assertCanAccess(User $user, Site $site, Company $company): void
    {
        if (! $this->canAccess($user, $site, $company)) {
            throw ValidationException::withMessages(['site_id' => 'You are not assigned to this site.']);
        }
    }

    /**
     * Validation guard for form input: the chosen site must be one the user may work with.
     */
    public function assertCanUseSiteId(User $user, ?int $siteId, Company $company, bool $allowNull = false): void
    {
        if (! $this->canAccessSiteId($user, $siteId, $company, $allowNull)) {
            throw ValidationException::withMessages(['site_id' => 'You are not assigned to this site.']);
        }
    }

    /**
     * Abort with 404 when a site-linked record is outside the user's permitted sites.
     */
    public function abortUnlessRecordAccessible(User $user, ?int $siteId, Company $company, bool $allowNull = true): void
    {
        abort_unless($this->canAccessSiteId($user, $siteId, $company, $allowNull), 404);
    }

    private function isCompanyAdmin(User $user): bool
    {
        return $user->hasRole(['company-admin', 'tenant_admin']);
    }
}
