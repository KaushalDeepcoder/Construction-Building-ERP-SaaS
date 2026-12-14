<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\DomainContext;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperAdmin() || ! $user->isActive()) {
            abort(403, 'Company user access required.');
        }

        $authorizedTenants = $this->resolveAuthorizedTenants($user);

        // Intersect with active domain's tenant mappings when a domain record is active
        $domain = app(DomainContext::class)->getDomain();
        if ($domain !== null) {
            $domainTenantIds = $domain->activeTenants()->pluck('tenants.id')->all();
            $authorizedTenants = $authorizedTenants->whereIn('id', $domainTenantIds)->values();
        }

        if ($authorizedTenants->isEmpty()) {
            abort(403, 'You do not have access to any active company on this domain.');
        }

        // Allow company selection route without an already-selected tenant
        if ($request->routeIs('company.select', 'company.select.store')) {
            return $next($request);
        }

        $sessionTenantId = $request->hasSession() ? $request->session()->get('active_tenant_id') : null;
        $selectedTenant = $sessionTenantId
            ? $authorizedTenants->firstWhere('id', (int) $sessionTenantId)
            : null;

        if (! $selectedTenant) {
            if ($request->hasSession()) {
                $request->session()->forget('active_tenant_id');
            }

            if ($authorizedTenants->count() === 1) {
                $selectedTenant = $authorizedTenants->first();
                if ($request->hasSession()) {
                    $request->session()->put('active_tenant_id', $selectedTenant->id);
                }
            } else {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Company selection required.'], 409);
                }

                return redirect()->route('company.select');
            }
        }

        if ($selectedTenant->status === 'deactivated') {
            abort(403, 'Company workspace is unavailable.');
        }

        app(TenantContext::class)->setTenant($selectedTenant);

        return $next($request);
    }

    /**
     * @return Collection<int, Tenant>
     */
    private function resolveAuthorizedTenants(\App\Models\User $user): Collection
    {
        $memberships = $user->activeTenants()->get();

        if ($memberships->isNotEmpty()) {
            return $memberships;
        }

        if ($user->tenant_id !== null && $user->tenant && $user->tenant->status !== 'deactivated') {
            return collect([$user->tenant]);
        }

        return collect();
    }
}
