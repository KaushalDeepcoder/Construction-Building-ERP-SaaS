<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = app(TenantContext::class)->getTenant();

        if (! $tenant) {
            abort(403, 'Tenant context not found.');
        }

        if ($tenant->status !== 'active') {
            return $this->denyOrRedirect($request, 'Your company account is currently '.$tenant->status.'. Please contact support or review billing.');
        }

        $subscription = $tenant->latestSubscription()->first();

        if (! $subscription || ! $subscription->isUsable()) {
            return $this->denyOrRedirect($request, 'Your subscription is inactive or expired. Please renew your plan to continue.');
        }

        return $next($request);
    }

    private function denyOrRedirect(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 402);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->withErrors(['subscription' => $message]);
    }
}
