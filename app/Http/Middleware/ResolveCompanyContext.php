<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\DomainContext;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = app(TenantContext::class)->getTenant();

        if (! $user || ! $tenant || $user->isSuperAdmin()) {
            return $next($request);
        }

        $authorizedCompanies = $this->resolveAuthorizedCompanies($user, $tenant);

        // Intersect with active domain-company mappings when domain has explicit company mappings
        $domain = app(DomainContext::class)->getDomain();
        if ($domain !== null) {
            $domainCompanyIds = $domain->activeCompanies()
                ->where('companies.tenant_id', $tenant->id)
                ->pluck('companies.id')
                ->all();

            if (! empty($domainCompanyIds)) {
                $authorizedCompanies = $authorizedCompanies->whereIn('id', $domainCompanyIds)->values();
            }
        }

        if ($authorizedCompanies->isEmpty()) {
            abort(403, 'You do not have access to any active company in this workspace.');
        }

        $sessionCompanyId = $request->hasSession() ? $request->session()->get('active_company_id') : null;
        $selectedCompany = $sessionCompanyId
            ? $authorizedCompanies->firstWhere('id', (int) $sessionCompanyId)
            : null;

        if (! $selectedCompany) {
            $selectedCompany = $authorizedCompanies->firstWhere('pivot.is_default', true)
                ?? $authorizedCompanies->firstWhere('is_default', true)
                ?? $authorizedCompanies->first();

            if ($selectedCompany && $request->hasSession()) {
                $request->session()->put('active_company_id', $selectedCompany->id);
            }
        }

        app(CompanyContext::class)->setCompany($selectedCompany);

        $tz = trim((string) ($selectedCompany->timezone ?? ''));
        if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }

        return $next($request);
    }

    /**
     * @return Collection<int, Company>
     */
    private function resolveAuthorizedCompanies(User $user, Tenant $tenant): Collection
    {
        $memberships = $user->activeCompanies($tenant->id)->get();

        if ($memberships->isNotEmpty()) {
            return $memberships;
        }

        // Backward-compatible fallback for legacy/test tenants without explicit company_user rows:
        // ensure the tenant has a default company and attach the tenant user if they have no explicit company restrictions.
        $hasAnyCompanyMembershipInTenant = $user->companies()
            ->where('companies.tenant_id', $tenant->id)
            ->exists();

        if ($hasAnyCompanyMembershipInTenant) {
            return collect();
        }

        $defaultCompany = $tenant->activeCompanies()->orderByDesc('is_default')->orderBy('id')->first();

        if (! $defaultCompany) {
            $defaultCompany = Company::create([
                'tenant_id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => Str::slug($tenant->slug ?: $tenant->name) ?: 'default',
                'code' => $tenant->code ?: 'COMP-'.$tenant->id,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'address' => $tenant->address_line_1,
                'tin_number' => $tenant->tax_number,
                'logo_path' => $tenant->logo_path,
                'primary_color' => $tenant->primary_color,
                'status' => 'active',
                'is_default' => true,
            ]);
        }

        $user->companies()->syncWithoutDetaching([
            $defaultCompany->id => [
                'tenant_id' => $tenant->id,
                'status' => 'active',
                'is_default' => true,
            ],
        ]);

        return collect([$defaultCompany]);
    }
}
