# Phase 1: Existing ERP Analysis

Reference repository inspected (read-only): `/var/www/html/Construction-Building-ERP`  
Target SaaS repository: `/var/www/html/Construction-Building-ERP-SaaS`

## 1. Company & Currency Architecture (Existing ERP)

- **Model**: `App\Models\Company` (`companies` table, `SoftDeletes`).
  - Fillable fields: `name`, `slug`, `email`, `website`, `phone`, `address`, `tagline`, `header_text`, `tin_number`, `vat_number`, `vat_percent`, `bank_name`, `bank_account_name`, `account_number`, `bank_branch`, `logo`, `status`, `is_default`, `quotation_api_sites`.
- **Service**: `App\Services\CompanySettingsService` resolves current company via `CompanyContext` and updates profile, tax/VAT, bank, and logo fields.
- **Livewire UI**: `App\Src\Admin\Modules\CompanySettings\CompanySettingsForm` manages company details + inline currency management.
- **Currency Model**: `App\Models\Currency` (`currencies` table, `BelongsToCompany`).
  - Columns: `id`, `company_id`, `code` (string 10), `name` (string 80), `symbol` (string 10, nullable), `rate` (decimal 18,6 default 1), `is_default` (bool), `is_active` (bool), `timestamps`.
  - Unique constraint: `['company_id', 'code']`.
  - Exchange rate: `1 unit of code = rate units of default currency`. `Currency::rateFor($code)` returns `1.0` for default currency or empty code.
  - Transactions (e.g., `product_purchases`) store `currency` (code) and `exchange_rate` (snapshot at transaction time).
  - Rules enforced: Default currency must stay active; at least one default currency must exist; saving a currency with `is_default = true` unsets `is_default` on other rows for that company.

## 2. Customer Management (Existing ERP)

- **Model**: `App\Models\Customer` (`customers` table, `BelongsToCompany`, `SoftDeletes`).
  - Fillable fields: `company_id`, `name`, `phone`, `email`, `address`, `tax_number`, `status` (boolean), `notes`.
- **Relationships**: `quotations()` (`hasMany`), `sites()` (`hasMany`).
- **Form (`CustomerForm`)**:
  - `name` (required, string, max 255)
  - `phone` (nullable, normalized to 7 digits in legacy Seychelles setup; SaaS uses flexible phone string)
  - `email` (nullable, email, max 255)
  - `address` (nullable, string)
  - `status` (`active` / `inactive` mapped to boolean)
- **Datatable (`CustomerDatatable`)**:
  - Search across `name`, `email`, `phone`, `tax_number`, `address`.
  - Filter by `status` (`active` / `inactive`).
  - Sort by `name`, `email`, `phone`, `created_at`, `id`.
  - Pagination (`per_page`: 10, 25, 50, 100).
  - Status toggle action (`toggleStatus`).
  - Delete action with permission check.
- **View (`CustomerView`)**:
  - Tabs: Quotations, Sites, Invoices, Payments.

## 3. Site Management (Existing ERP)

- **Model**: `App\Models\Site` (`sites` table, `BelongsToCompany`, `SoftDeletes`).
  - Fillable fields: `name`, `nearby_store`, `code`, `location`, `start_date`, `end_date`, `budget_amount`, `expected_delivery_date`, `type`, `work_type`, `site_manager_id`, `customer_id`, `address`, `city`, `state`, `zip_code`, `country`, `contact_person`, `contact_email`, `contact_phone`, `status`, `description`.
- **Enum (`SiteTypeEnum`)**:
  - `commercial` ('Commercial')
  - `industrial` ('Industrial')
  - `structural` ('Structural')
  - `residential` ('Residential')
  - `maintenance` ('Maintenance')
- **Work Type**: Free text input (`work_type`, nullable, string max 255) in `SiteForm`.
- **Status**: Boolean (`1` = Active, `0` = Inactive) in existing ERP; SaaS uses workflow statuses (`planned`, `active`, `on_hold`, `completed`, `cancelled`).
- **Multi-Supervisor Assignment**:
  - Pivot table `site_moderator` (`site_id`, `moderator_id`, timestamps).
  - `site_manager_id` retained on `sites` for backward compatibility (populated with first selected supervisor).
  - Assignable roles: `SiteSupervisor`, `Engineer`, etc.
- **Datatable (`SiteDatatable`)**:
  - Search by site name/location/code.
  - Filters: Supervisor, Nearby Store, Status.
  - Sorting & pagination.
  - Delete guard: Blocks deletion if site has pending orders; deactivates active sites before soft-deleting.
- **View (`SiteView`)**:
  - Displays site info, assigned supervisors, budget, and tabs for Quotations, Orders, Stock Transfers, Wastages.

## 4. Key SaaS Enhancements Required Beyond Legacy ERP

1. **Multi-Currency Master + Company Currency Mapping**:
   - Central `currencies` master (`code`, `name`, `symbol`, `decimal_places`, `is_active`) + `company_currencies` pivot (`tenant_id`, `company_id`, `currency_id`, `exchange_rate`, `is_default`, `is_active`) so companies can enable multiple currencies from a supported list, set a default, and safely prevent disabling currencies in use.
2. **Site Budget Currency**:
   - `sites.budget_currency_code` (and `site_budgets.currency_code`) so each site's estimated budget stores both numeric `estimated_budget` and `budget_currency_code`, displaying the currency symbol dynamically without hardcoding.
3. **Many-to-Many Site–Customer Assignment**:
   - Pivot table `site_customer` (`tenant_id`, `company_id`, `site_id`, `customer_id`, timestamps) so one site can have multiple customers and one customer can belong to multiple sites, while keeping `sites.customer_id` synced to the primary customer for backward compatibility.
4. **Strict Company Isolation**:
   - All queries, route model bindings, form validations, customer/supervisor picklists, and currency configurations strictly scoped to the active `CompanyContext` and `TenantContext`.
