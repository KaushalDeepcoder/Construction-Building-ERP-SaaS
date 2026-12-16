<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyContext;
use App\Services\DomainContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyManagementController extends Controller
{
    use AuthorizesRequests;
    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Company::class);

        $tenant = $tenantContext->getTenant();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('companies', 'code')->where('tenant_id', $tenant->id),
            ],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'header_text' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'tin_number' => ['nullable', 'string', 'max:100'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:191'],
            'bank_account_name' => ['nullable', 'string', 'max:191'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'bank_branch' => ['nullable', 'string', 'max:191'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'company';
        $slug = $baseSlug;
        $counter = 1;
        while (Company::withTrashed()->where('tenant_id', $tenant->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $code = $validated['code'] ?? strtoupper(Str::limit($baseSlug, 10, '')).'-'.strtoupper(Str::random(4));

        $company = Company::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'code' => $code,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'tagline' => $validated['tagline'] ?? null,
            'header_text' => $validated['header_text'] ?? null,
            'address' => $validated['address'] ?? null,
            'tin_number' => $validated['tin_number'] ?? null,
            'vat_number' => $validated['vat_number'] ?? null,
            'vat_percent' => $validated['vat_percent'] ?? 15.00,
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'bank_branch' => $validated['bank_branch'] ?? null,
            'primary_color' => $validated['primary_color'] ?? null,
            'status' => $validated['status'] ?? 'active',
            'is_default' => false,
        ]);

        $adminRole = app(\App\Services\Authorization\RoleService::class)->seedDefaultCompanyRoles($company, $request->user()?->id);
        app(\App\Services\CurrencyService::class)->ensureCompanyHasDefaultCurrency($company, 'USD');

        // Attach creator to the new company with Company Admin role
        $request->user()->companies()->syncWithoutDetaching([
            $company->id => [
                'tenant_id' => $tenant->id,
                'role_id' => $adminRole->id,
                'status' => 'active',
                'is_default' => false,
            ],
        ]);

        $request->user()->roles()->syncWithoutDetaching([
            $adminRole->id => [
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'created_at' => now(),
            ],
        ]);

        return back()->with('status', "Company {$company->name} created.");
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $this->authorize('update', $company);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'header_text' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'tin_number' => ['nullable', 'string', 'max:100'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:191'],
            'bank_account_name' => ['nullable', 'string', 'max:191'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'bank_branch' => ['nullable', 'string', 'max:191'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
        ]);

        $company->update($validated);

        return back()->with('status', "Company {$company->name} updated.");
    }

    public function destroy(Company $company): RedirectResponse
    {
        $this->authorize('delete', $company);

        $company->delete();

        return back()->with('status', 'Company deleted.');
    }

    public function switchCompany(
        Request $request,
        Company $company,
        DomainContext $domainContext,
        CompanyContext $companyContext
    ): RedirectResponse {
        $this->authorize('switch', $company);

        $domain = $domainContext->getDomain();
        if ($domain !== null) {
            $domainCompanyIds = $domain->activeCompanies()
                ->where('companies.tenant_id', $company->tenant_id)
                ->pluck('companies.id')
                ->all();

            if (! empty($domainCompanyIds) && ! in_array($company->id, $domainCompanyIds, true)) {
                abort(403, 'Company is not accessible on this domain.');
            }
        }

        $request->session()->put('active_company_id', $company->id);
        $companyContext->setCompany($company);

        return back()->with('status', "Switched active company to {$company->name}.");
    }
}
