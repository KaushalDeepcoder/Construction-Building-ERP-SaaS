<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DomainController extends Controller
{
    public function index(Request $request): View
    {
        $query = Domain::query()->withCount('tenants');

        if ($search = trim((string) $request->input('search'))) {
            $query->where('domain', 'like', "%{$search}%");
        }
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $domains = $query->latest()->paginate(15)->withQueryString();

        return view('admin.domains.index', compact('domains'));
    }

    public function create(): View
    {
        $tenants = Tenant::query()->orderBy('name')->get();

        return view('admin.domains.create', compact('tenants'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['domain' => Domain::normalizeHost((string) $request->input('domain'))]);

        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:191', 'unique:domains,domain'],
            'type' => ['required', Rule::in(['shared', 'custom'])],
            'ssl_status' => ['required', Rule::in(['none', 'pending', 'active', 'failed'])],
            'status' => ['required', Rule::in(['pending', 'active', 'inactive', 'suspended'])],
            'tenant_ids' => ['nullable', 'array'],
            'tenant_ids.*' => ['exists:tenants,id'],
        ]);

        if ($validated['type'] === 'custom' && $validated['status'] === 'active') {
            return back()->withInput()->withErrors([
                'status' => 'Custom domains must be verified before they can be activated.',
            ]);
        }

        $domain = DB::transaction(function () use ($validated): Domain {
            $isShared = $validated['type'] === 'shared';

            $domain = Domain::create([
                'domain' => $validated['domain'],
                'type' => $validated['type'],
                'is_verified' => $isShared,
                'verified_at' => $isShared ? now() : null,
                'ssl_status' => $validated['ssl_status'],
                'status' => $validated['status'],
            ]);

            if (! empty($validated['tenant_ids'])) {
                $syncData = collect($validated['tenant_ids'])
                    ->mapWithKeys(fn ($id) => [$id => ['status' => 'active', 'is_primary' => false]])
                    ->all();
                $domain->tenants()->sync($syncData);
            }

            return $domain;
        });

        return redirect()->route('admin.domains.show', $domain)->with('status', 'Domain created successfully.');
    }

    public function show(Domain $domain): View
    {
        $domain->load('tenants');
        $availableTenants = Tenant::query()->orderBy('name')->get();

        return view('admin.domains.show', compact('domain', 'availableTenants'));
    }

    public function update(Request $request, Domain $domain): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['shared', 'custom'])],
            'ssl_status' => ['required', Rule::in(['none', 'pending', 'active', 'failed'])],
            'status' => ['required', Rule::in(['pending', 'active', 'inactive', 'suspended'])],
        ]);

        if ($validated['type'] === 'custom' && $validated['status'] === 'active' && ! $domain->is_verified) {
            return back()->withErrors([
                'status' => 'Cannot activate an unverified custom domain.',
            ]);
        }

        $domain->update($validated);

        return back()->with('status', 'Domain updated successfully.');
    }

    public function verify(Request $request, Domain $domain): RedirectResponse
    {
        $domain->update([
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        return back()->with('status', 'Domain ownership verified. Note: SSL status must be configured separately.');
    }

    public function attachTenant(Request $request, Domain $domain): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $isPrimary = $request->boolean('is_primary');

        DB::transaction(function () use ($domain, $validated, $isPrimary): void {
            if ($isPrimary) {
                DB::table('domain_tenant')
                    ->where('tenant_id', $validated['tenant_id'])
                    ->update(['is_primary' => false]);
            }

            $domain->tenants()->syncWithoutDetaching([
                $validated['tenant_id'] => [
                    'is_primary' => $isPrimary,
                    'status' => 'active',
                ],
            ]);
        });

        return back()->with('status', 'Company assigned to domain.');
    }

    public function detachTenant(Domain $domain, Tenant $tenant): RedirectResponse
    {
        $domain->tenants()->detach($tenant->id);

        return back()->with('status', 'Company removed from domain.');
    }

    public function destroy(Domain $domain): RedirectResponse
    {
        $domain->delete();

        return redirect()->route('admin.domains.index')->with('status', 'Domain deleted.');
    }
}
