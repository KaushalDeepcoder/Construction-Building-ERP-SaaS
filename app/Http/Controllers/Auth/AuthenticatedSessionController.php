<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\DomainContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isSuperAdmin() && ! $this->hasUsableCompanySubscription($user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withInput(['email' => $request->input('email')])
                ->withErrors([
                    'subscription' => 'Your company subscription plan has expired or is inactive. Please contact the administrator to renew or activate your plan.',
                ]);
        }

        $defaultRoute = $user->isSuperAdmin()
            ? route('admin.dashboard', absolute: false)
            : route('company.dashboard', absolute: false);

        return redirect()->intended($defaultRoute);
    }

    private function hasUsableCompanySubscription(User $user): bool
    {
        $authorizedTenants = $user->activeTenants()->get();

        if ($authorizedTenants->isEmpty() && $user->tenant_id !== null && $user->tenant && $user->tenant->status !== 'deactivated') {
            $authorizedTenants = collect([$user->tenant]);
        }

        $domain = app(DomainContext::class)->getDomain();
        if ($domain !== null) {
            $domainTenantIds = $domain->activeTenants()->pluck('tenants.id')->all();
            $authorizedTenants = $authorizedTenants->whereIn('id', $domainTenantIds)->values();
        }

        foreach ($authorizedTenants as $tenant) {
            if ($tenant->status !== 'active') {
                continue;
            }

            $subscription = $tenant->latestSubscription()->first();
            if ($subscription && $subscription->isUsable()) {
                return true;
            }
        }

        return false;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
