# Phase 1: Company Settings Module

## Overview
Company Settings are strictly company-scoped via `CompanyContext` and `TenantContext` in `App\Http\Controllers\Company\SettingsController`.

## Preserved Fields (`companies` table)
- General: `name`, `slug`, `code`, `email`, `phone`, `website`, `tagline`, `header_text`, `address`
- Tax & Banking: `tin_number`, `vat_number`, `vat_percent`, `bank_name`, `bank_account_name`, `account_number`, `bank_branch`
- Branding & Locale: `logo_path`, `primary_color`, `timezone`, `date_format`, `default_currency_code`
- Integration & Status: `quotation_api_sites`, `status`, `is_default`

## Validation & Security
- Handled by `App\Http\Requests\Company\UpdateCompanySettingsRequest`.
- Protected by `permission:settings.view` and `permission:settings.edit`.
- Tenant-level profile syncing only occurs when updating the tenant's default company (`$company->is_default === true`), preventing Company B from altering Company A or Tenant-level defaults.
