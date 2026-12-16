# Phase 1: Implementation Plan

## Execution Order

1. **Step 1: Existing ERP Analysis & Field Mapping** (Completed)
   - Produce `PHASE_1_EXISTING_ERP_ANALYSIS.md`, `PHASE_1_FIELD_MAPPING.md`, `PHASE_1_IMPLEMENTATION_PLAN.md`.
2. **Step 2: Company Settings & Multi-Currency Management**
   - Migration:
     - Add `quotation_api_sites`, `timezone`, `date_format`, `default_currency_code` to `companies`.
     - Create `currencies` master table (`code`, `name`, `symbol`, `decimal_places`, `is_active`).
     - Create `company_currencies` pivot table (`tenant_id`, `company_id`, `currency_id`, `exchange_rate`, `is_default`, `is_active`).
     - Add `budget_currency_code` to `sites` and `currency_code` to `site_budgets`.
     - Create `site_customer` pivot table (`tenant_id`, `company_id`, `site_id`, `customer_id`).
     - Add `expected_delivery_date` to `sites`.
   - Seed supported ISO currencies (`INR`, `USD`, `AED`, `GBP`, `EUR`, `SAR`, `QAR`, `OMR`, `KWD`, `BHD`, `SCR`, `FC`, `CAD`, `AUD`, `SGD`, `JPY`, etc.) via seeder/migration.
   - Models & Services:
     - `App\Models\Currency`, `App\Models\CompanyCurrency`.
     - `App\Services\CurrencyService` (enable/disable, set default, safe removal check, format amount using currency symbol & decimal places, exchange rate lookup).
     - `App\Support\Money` / Blade helper `@money($amount, $currencyCode)` or `<x-money>` component.
     - Dedicated Form Requests: `UpdateCompanySettingsRequest`, `SyncCompanyCurrenciesRequest`.
   - Controller & Views:
     - Update `Company\SettingsController` to manage the active company's settings (strictly company-scoped, not overwriting other companies) and multi-currency configuration.
     - TailAdmin Blade UI for Company Settings (General, Tax/VAT, Bank, Branding, Multi-Currency Manager).
3. **Step 3: Customer Management**
   - Update `Customer` model: add `sites()` `BelongsToMany` via `site_customer` (plus `primarySites()` `HasMany`).
   - Dedicated Form Requests: `StoreCustomerRequest`, `UpdateCustomerRequest` (company-scoped uniqueness on `code` and duplicate `email`/`phone` guard if applicable, email/phone/tax_number validation).
   - `CustomerController`: `index` (search, status filter, sorting, pagination), `create`, `store`, `show`, `edit`, `update`, `toggleStatus`, `destroy` (dependency check: block delete if assigned to active sites or financial records).
   - TailAdmin views: `index.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php` using reusable Blade components.
4. **Step 4 & 5 & 6: Site Management, Multi-Customer, Multi-Supervisor & Budget Currency**
   - Enum: `App\Enums\SiteType` (`commercial`, `industrial`, `structural`, `residential`, `maintenance`).
   - Update `Site` model:
     - `customers()` `BelongsToMany` (`site_customer`).
     - `managers()` / `supervisors()` `BelongsToMany` (`site_user`).
     - `budgetCurrency()` / formatted budget helper.
     - Future-ready relationships (`purchases()`, `orders()`, `expenses()`, `payments()`).
   - Dedicated Form Requests: `StoreSiteRequest`, `UpdateSiteRequest` (company-scoped uniqueness, `expected_end_date >= start_date`, enabled currency check for `budget_currency_code`, company-scoped validation for `customer_ids.*` and `supervisor_ids.*`).
   - Service: `App\Services\SiteService` for atomic create/update with pivot syncing.
   - `SiteController`: `index` (search, customer/supervisor/status/type/work_type/date filters, sorting, pagination), `create`, `store`, `show`, `edit`, `update`, `destroy` (dependency check).
   - Reusable multi-select JS/Blade component (`resources/js/components/multi-select.js`, `resources/views/components/form/multi-select.blade.php`) and currency-input JS/Blade component (`resources/js/modules/sites/budget-currency.js`), zero inline JS/CSS.
   - TailAdmin 7-section Site form (`_form.blade.php` shared by `create` & `edit`), `index.blade.php`, `show.blade.php`.
5. **Step 7 & 8: Tenant/Company Isolation, RBAC, Tests & Docs**
   - Verify RBAC permissions (`settings.*`, `customers.*`, `sites.*`) and company membership scoping.
   - Run full existing test suite + new Phase 1 feature tests.
   - Run `npm run build` (Vite) and verify zero inline scripts/styles.
   - Write Phase 1 module documentation & test results.
