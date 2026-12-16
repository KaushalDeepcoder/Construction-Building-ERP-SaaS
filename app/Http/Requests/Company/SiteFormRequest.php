<?php

namespace App\Http\Requests\Company;

use App\Enums\SiteType;
use App\Models\Company;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class SiteFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function ignoreSiteId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $company = app(CompanyContext::class)->getCompany()
            ?? Company::query()->where('tenant_id', $tenantId)->orderByDesc('is_default')->first();
        $companyId = $company?->id;
        $ignoreId = $this->ignoreSiteId();

        $enabledCurrencyCodes = $company
            ? app(CurrencyService::class)->enabledCodesForCompany($company)
            : ['USD'];

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('sites', 'code')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('sites', 'name')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'nearby_store' => ['nullable', 'string', 'max:100'],
            'client_name' => ['nullable', 'string', 'max:191'],
            'manager_id' => [
                'nullable',
                'integer',
                Rule::exists('company_user', 'user_id')
                    ->where('company_id', $companyId)
                    ->where('status', 'active'),
            ],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where(fn ($c) => $c->where('company_id', $companyId)->orWhereNull('company_id')))
                    ->whereNull('deleted_at'),
            ],
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => [
                'integer',
                Rule::exists('customers', 'id')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where(fn ($c) => $c->where('company_id', $companyId)->orWhereNull('company_id')))
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'supervisor_ids' => ['nullable', 'array'],
            'supervisor_ids.*' => [
                'integer',
                Rule::exists('company_user', 'user_id')
                    ->where('company_id', $companyId)
                    ->where('status', 'active'),
            ],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'estimated_budget' => ['required', 'numeric', 'min:0'],
            'budget_currency_code' => ['nullable', 'string', 'max:10', Rule::in($enabledCurrencyCodes)],
            'type' => ['nullable', 'string', Rule::in(SiteType::values())],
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'budget_currency_code.in' => 'The selected budget currency is not enabled for this company.',
            'customer_ids.*.exists' => 'Selected customer must be an active customer of this company.',
            'supervisor_ids.*.exists' => 'Selected supervisor must be an active member of this company.',
            'expected_end_date.after_or_equal' => 'End date must be on or after the start date.',
        ];
    }
}
