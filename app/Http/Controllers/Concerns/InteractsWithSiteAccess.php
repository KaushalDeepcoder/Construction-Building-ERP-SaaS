<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CashInHand;
use App\Models\Company;
use App\Services\CompanyContext;
use App\Services\SiteAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait InteractsWithSiteAccess
{
    protected function siteAccess(): SiteAccessService
    {
        return app(SiteAccessService::class);
    }

    protected function activeCompany(): Company
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);

        return $company;
    }

    /**
     * Sites the current user may pick in forms and filters.
     */
    protected function accessibleSites(array $with = []): Collection
    {
        return $this->siteAccess()
            ->queryFor(request()->user(), $this->activeCompany())
            ->with($with)
            ->orderBy('name')
            ->get();
    }

    /**
     * Active members of the company, for "employee / holder" pickers.
     */
    protected function companyUsers(): Collection
    {
        return $this->activeCompany()->members()
            ->wherePivot('status', 'active')
            ->where('users.is_super_admin', false)
            ->orderBy('users.name')
            ->get();
    }

    /**
     * Active cash holders on sites the user can reach.
     */
    protected function accessibleCashHolders(): Collection
    {
        return $this->scopeToAccessibleSites(CashInHand::query())
            ->with(['user', 'site'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<int>|null null when the user may see every site of the company
     */
    protected function permittedSiteIds(): ?array
    {
        return $this->siteAccess()->permittedSiteIds(request()->user(), $this->activeCompany());
    }

    protected function scopeToAccessibleSites(Builder $query, string $column = 'site_id', bool $includeUnassigned = false): Builder
    {
        return $this->siteAccess()->scopeQuery($query, request()->user(), $this->activeCompany(), $column, $includeUnassigned);
    }

    protected function assertSiteSelectable(?int $siteId, bool $allowNull = false): void
    {
        $this->siteAccess()->assertCanUseSiteId(request()->user(), $siteId, $this->activeCompany(), $allowNull);
    }

    protected function abortUnlessSiteAccessible(?int $siteId, bool $allowNull = true): void
    {
        $this->siteAccess()->abortUnlessRecordAccessible(request()->user(), $siteId, $this->activeCompany(), $allowNull);
    }
}
