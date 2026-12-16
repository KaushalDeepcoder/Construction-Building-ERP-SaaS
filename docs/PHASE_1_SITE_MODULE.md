# Phase 1: Site Management Module

## Model & Relationships (`App\Models\Site`)
- Scoped by `BelongsToTenant` and `BelongsToCompany`.
- Enum: `App\Enums\SiteType` (`commercial`, `industrial`, `structural`, `residential`, `maintenance`).
- **Multi-Customer**: `customers()` (`BelongsToMany` via `site_customer`), with `customer_id` synced to primary customer for backward compatibility.
- **Multi-Supervisor**: `managers()` / `supervisors()` (`BelongsToMany` via `site_user`), with `manager_id` synced to primary supervisor.
- **Budget Currency**: Stores numeric `estimated_budget` + `budget_currency_code` (validated against `CurrencyService::enabledCodesForCompany()`).
- **Future Module Hooks**: `warehouses()`, `budgets()`, `purchases()`, `orders()`, `expenses()`.

## Service & Validation
- `App\Services\SiteService` handles atomic create/update and pivot syncing, eligible company-scoped customers/supervisors, and deletion blockers.
- `StoreSiteRequest` / `UpdateSiteRequest` (extending `SiteFormRequest`) enforce:
  - Company-scoped unique `code` and `name`.
  - `expected_end_date >= start_date` and `expected_delivery_date >= start_date`.
  - `budget_currency_code` must be enabled for the active company.
  - `customer_ids.*` must be active customers of the active company.
  - `supervisor_ids.*` must be active members (`company_user.status = 'active'`) of the active company.

## UI & Assets
- 7-section TailAdmin form (`resources/views/company/sites/_form.blade.php`) with reusable `<x-form.multi-select>` component.
- Vite JS modules: `resources/js/components/multi-select.js` and `resources/js/modules/sites/budget-currency.js`.
- Zero inline `<script>`, `on*` handlers, or `style=` attributes.
