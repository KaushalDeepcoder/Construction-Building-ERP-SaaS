<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Site;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\PlanLimitService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Site::query()->with(['manager', 'managers', 'customer']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%"));
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        $sites = $query->latest()->paginate(15)->withQueryString();

        return view('company.sites.index', compact('sites'));
    }

    public function create(TenantContext $context): View
    {
        $managers = User::query()->where('tenant_id', $context->getTenantId())->where('status', 'active')->orderBy('name')->get();
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.sites.create', compact('managers', 'customers', 'warehouses'));
    }

    public function store(Request $request, TenantContext $context, CompanyContext $companyContext, PlanLimitService $limits): RedirectResponse
    {
        $tenant = $context->getTenant();
        $limits->assertCanCreateSite($tenant);

        $validated = $this->validateSite($request, $tenant->id);
        $supervisorIds = $validated['supervisor_ids'] ?? [];
        unset($validated['supervisor_ids']);

        if (empty($validated['manager_id']) && ! empty($supervisorIds)) {
            $validated['manager_id'] = $supervisorIds[0];
        }

        $site = Site::create($validated);

        if (! empty($supervisorIds)) {
            $syncData = collect($supervisorIds)->mapWithKeys(fn ($uid) => [
                (int) $uid => ['tenant_id' => $tenant->id, 'company_id' => $companyContext->getCompanyId()],
            ])->all();
            $site->managers()->sync($syncData);
        }

        return redirect()->route('company.sites.index')->with('status', 'Site created successfully.');
    }

    public function edit(Site $site, TenantContext $context): View
    {
        $managers = User::query()->where('tenant_id', $context->getTenantId())->where('status', 'active')->orderBy('name')->get();
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.sites.edit', compact('site', 'managers', 'customers', 'warehouses'));
    }

    public function update(Request $request, Site $site, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $this->validateSite($request, $context->getTenantId(), $site->id);
        $supervisorIds = $validated['supervisor_ids'] ?? null;
        unset($validated['supervisor_ids']);

        if ($supervisorIds !== null) {
            if (empty($validated['manager_id']) && ! empty($supervisorIds)) {
                $validated['manager_id'] = $supervisorIds[0];
            }
            $syncData = collect($supervisorIds)->mapWithKeys(fn ($uid) => [
                (int) $uid => ['tenant_id' => $context->getTenantId(), 'company_id' => $companyContext->getCompanyId()],
            ])->all();
            $site->managers()->sync($syncData);
        }

        $site->update($validated);

        return redirect()->route('company.sites.index')->with('status', 'Site updated successfully.');
    }

    public function destroy(Site $site): RedirectResponse
    {
        $site->delete();

        return redirect()->route('company.sites.index')->with('status', 'Site deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSite(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('sites', 'code')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'location' => ['nullable', 'string', 'max:255'],
            'nearby_store' => ['nullable', 'string', 'max:100'],
            'client_name' => ['nullable', 'string', 'max:191'],
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'supervisor_ids' => ['nullable', 'array'],
            'supervisor_ids.*' => ['integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'estimated_budget' => ['required', 'numeric', 'min:0'],
            'type' => ['nullable', 'string', 'max:50'],
            'work_type' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:191'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['planned', 'active', 'on_hold', 'completed', 'cancelled'])],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
