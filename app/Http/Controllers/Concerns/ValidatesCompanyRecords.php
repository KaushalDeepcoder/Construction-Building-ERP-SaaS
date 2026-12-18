<?php

namespace App\Http\Controllers\Concerns;

use App\Services\CompanyContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait ValidatesCompanyRecords
{
    /**
     * `exists` rule limited to the active tenant and company, so IDs from sister companies are rejected.
     */
    protected function companyExists(string $table, string $column = 'id'): Exists
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);

        return Rule::exists($table, $column)
            ->where('tenant_id', $company->tenant_id)
            ->where('company_id', $company->id);
    }

    /**
     * The user must be an active member of the active company (users are not tenant-scoped models).
     */
    protected function companyMemberExists(): Exists
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);

        return Rule::exists('company_user', 'user_id')
            ->where('company_id', $company->id)
            ->where('status', 'active');
    }
}
