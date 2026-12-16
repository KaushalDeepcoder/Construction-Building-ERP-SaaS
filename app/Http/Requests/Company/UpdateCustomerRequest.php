<?php

namespace App\Http\Requests\Company;

use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();
        $customerId = $this->route('customer')?->id ?? $this->route('customer');

        return [
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('customers', 'code')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
                    ->whereNull('deleted_at')
                    ->ignore($customerId),
            ],
            'name' => ['required', 'string', 'max:191'],
            'email' => [
                'nullable',
                'email',
                'max:191',
                Rule::unique('customers', 'email')
                    ->where('tenant_id', $tenantId)
                    ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
                    ->whereNull('deleted_at')
                    ->ignore($customerId),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Customer name is required.',
            'phone.regex' => 'Enter a valid phone number (7 to 20 characters).',
            'email.unique' => 'A customer with this email already exists in this company.',
        ];
    }
}
