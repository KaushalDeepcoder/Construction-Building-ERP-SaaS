# Phase 1: Field Mapping (Existing ERP -> SaaS)

## 1. Company Settings & Multi-Currency

| Existing ERP (`companies` / `currencies`) | SaaS Target (`companies` / `currencies` / `company_currencies`) | Notes |
|---|---|---|
| `companies.name` | `companies.name` | Preserved |
| `companies.slug` | `companies.slug` | Preserved |
| `companies.email` | `companies.email` | Preserved |
| `companies.website` | `companies.website` | Preserved |
| `companies.phone` | `companies.phone` | Preserved |
| `companies.address` | `companies.address` | Preserved |
| `companies.tagline` | `companies.tagline` | Preserved |
| `companies.header_text` | `companies.header_text` | Preserved |
| `companies.tin_number` | `companies.tin_number` | Preserved |
| `companies.vat_number` | `companies.vat_number` | Preserved |
| `companies.vat_percent` | `companies.vat_percent` | Preserved (`decimal(5,2)`) |
| `companies.bank_name` | `companies.bank_name` | Preserved |
| `companies.bank_account_name` | `companies.bank_account_name` | Preserved |
| `companies.account_number` | `companies.account_number` | Preserved |
| `companies.bank_branch` | `companies.bank_branch` | Preserved |
| `companies.logo` | `companies.logo_path` | Existing SaaS column name |
| `companies.status` | `companies.status` | `'active' \| 'inactive' \| 'suspended'` |
| `companies.is_default` | `companies.is_default` | Preserved |
| `companies.quotation_api_sites` | `companies.quotation_api_sites` | Add to SaaS `companies` table |
| *(new)* | `companies.timezone`, `companies.date_format`, `companies.default_currency_code` | Company-scoped settings |
| `currencies.code` | `currencies.code` (Master) | ISO 4217 code (INR, USD, AED, GBP, EUR, etc.) |
| `currencies.name` | `currencies.name` (Master) | Currency name |
| `currencies.symbol` | `currencies.symbol` (Master) | Currency symbol (`₹`, `$`, `د.إ`, `£`, `€`, etc.) |
| *(new)* | `currencies.decimal_places` (Master) | Default `2` |
| `currencies.rate` | `company_currencies.exchange_rate` | Company-specific exchange rate to default currency |
| `currencies.is_default` | `company_currencies.is_default` | Default currency per company |
| `currencies.is_active` | `company_currencies.is_active` | Enabled/disabled per company |

## 2. Customer Management

| Existing ERP (`customers`) | SaaS Target (`customers`) | Notes |
|---|---|---|
| *(tenant)* | `customers.tenant_id` | Multi-tenant isolation |
| `customers.company_id` | `customers.company_id` | Company isolation |
| *(new in SaaS)* | `customers.code` | Unique per company (`['company_id', 'code']`) |
| `customers.name` | `customers.name` | Required |
| `customers.phone` | `customers.phone` | Nullable, validated |
| `customers.email` | `customers.email` | Nullable, email validation |
| `customers.address` | `customers.address` | Nullable |
| `customers.tax_number` | `customers.tax_number` | Nullable |
| `customers.status` (bool) | `customers.is_active` (bool) | Existing SaaS column |
| `customers.notes` | `customers.notes` | Preserved |
| *(SaaS)* | `customers.opening_balance`, `customers.current_balance` | Preserved |
| `sites.customer_id` | `site_customer` pivot + `sites.customer_id` | Upgraded to M:N |

## 3. Site Management

| Existing ERP (`sites`) | SaaS Target (`sites`) | Notes |
|---|---|---|
| *(tenant)* | `sites.tenant_id` | Multi-tenant isolation |
| `sites.company_id` | `sites.company_id` | Company isolation |
| `sites.name` | `sites.name` | Required, unique per company |
| `sites.code` | `sites.code` | Required, unique per company |
| `sites.location` | `sites.location` | Required (aligned with ERP) |
| `sites.nearby_store` | `sites.nearby_store` | Preserved |
| `sites.start_date` | `sites.start_date` | Date |
| `sites.end_date` | `sites.expected_end_date` | Existing SaaS column (`>= start_date`) |
| `sites.expected_delivery_date` | `sites.expected_delivery_date` | Add to SaaS `sites` table |
| `sites.budget_amount` | `sites.estimated_budget` | Numeric decimal(15,2) |
| *(new)* | `sites.budget_currency_code` | Selected from company enabled currencies |
| `sites.type` (`SiteTypeEnum`) | `sites.type` (`App\Enums\SiteType`) | `commercial`, `industrial`, `structural`, `residential`, `maintenance` |
| `sites.work_type` | `sites.work_type` | Preserved (nullable string) |
| `sites.site_manager_id` | `sites.manager_id` | Primary supervisor (legacy compat) |
| `site_moderator` pivot | `site_user` pivot | Multi-supervisor M:N (`tenant_id`, `company_id`, `site_id`, `user_id`) |
| `sites.customer_id` | `sites.customer_id` + `site_customer` pivot | Multi-customer M:N (`tenant_id`, `company_id`, `site_id`, `customer_id`) |
| `sites.address`, `city`, `state`, `zip_code`, `country` | Preserved on `sites` | Same column names |
| `sites.contact_person`, `contact_email`, `contact_phone` | Preserved on `sites` | Same column names |
| `sites.status` (bool) | `sites.status` (`planned`, `active`, `on_hold`, `completed`, `cancelled`) | SaaS workflow enum |
| `sites.description` | `sites.description` | Preserved |
