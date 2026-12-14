<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\DomainContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySwitchController extends Controller
{
    public function index(Request $request, DomainContext $domainContext): View|RedirectResponse
    {
        $user = $request->user();
        $tenants = $user->activeTenants()->get();

        if ($tenants->isEmpty() && $user->tenant) {
            $tenants = collect([$user->tenant]);
        }

        if ($domain = $domainContext->getDomain()) {
            $allowedIds = $domain->activeTenants()->pluck('tenants.id')->all();
            $tenants = $tenants->whereIn('id', $allowedIds)->values();
        }

        if ($tenants->isEmpty()) {
            abort(403, 'No authorized companies available on this domain.');
        }

        return view('company.select-company', compact('tenants'));
    }

    public function store(Request $request, DomainContext $domainContext, TenantContext $tenantContext): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        $tenants = $user->activeTenants()->get();
        if ($tenants->isEmpty() && $user->tenant) {
            $tenants = collect([$user->tenant]);
        }

        if ($domain = $domainContext->getDomain()) {
            $allowedIds = $domain->activeTenants()->pluck('tenants.id')->all();
            $tenants = $tenants->whereIn('id', $allowedIds)->values();
        }

        /** @var Tenant|null $target */
        $target = $tenants->firstWhere('id', (int) $validated['tenant_id']);

        if (! $target) {
            abort(403, 'Unauthorized company selection.');
        }

        $request->session()->put('active_tenant_id', $target->id);
        $request->session()->regenerate();
        $tenantContext->setTenant($target);

        return redirect()->route('company.dashboard')->with('status', "Switched to {$target->name}.");
    }
}
