<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $tenant = app(TenantContext::class)->getTenant();

        if (! $tenant) {
            abort(403, 'Tenant context not found.');
        }

        $subscription = $tenant->latestSubscription()->with('plan.modules')->first();

        if (! $subscription || ! $subscription->isUsable() || ! $subscription->plan) {
            abort(403, 'Active subscription required to access this module.');
        }

        if (! $subscription->plan->hasModule($moduleKey)) {
            abort(403, "The '{$moduleKey}' module is not included in your current subscription plan.");
        }

        return $next($request);
    }
}
