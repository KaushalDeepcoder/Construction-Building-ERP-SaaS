<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Automatically scopes queries and creation to the active CompanyContext.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = app(CompanyContext::class)->getCompanyId();

            if ($companyId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('company_id'), $companyId);
            }
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('company_id') === null) {
                $companyId = app(CompanyContext::class)->getCompanyId()
                    ?? static::defaultCompanyIdForTenant($model->getAttribute('tenant_id') ?? app(TenantContext::class)->getTenantId());

                if ($companyId !== null) {
                    $model->setAttribute('company_id', $companyId);
                }
            }
        });
    }

    /**
     * Rows created outside a request (console, jobs, provisioning) still need an owner, otherwise the
     * strict company scope would hide them.
     */
    protected static function defaultCompanyIdForTenant(mixed $tenantId): ?int
    {
        if (! $tenantId) {
            return null;
        }

        $companyId = Company::query()->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('id');

        return $companyId !== null ? (int) $companyId : null;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->withoutGlobalScope('company')
            ->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function scopeWithoutCompanyScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('company');
    }
}
