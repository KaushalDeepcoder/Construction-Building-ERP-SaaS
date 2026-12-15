# Project Architecture Audit — Construction Building ERP SaaS

**Project Path:** `/var/www/html/Construction-Building-ERP-SaaS`  
**Stack:** Laravel 12, PHP 8.3+, MySQL 8, TailAdmin UI, Blade, Alpine.js 3.17, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 7

---

## 1. Current Architecture Overview

### 1.1 Backend Layer Inventory
- **Models (`app/Models/`):** 67 Eloquent models + 2 scoping traits (`BelongsToTenant`, `BelongsToCompany`).
- **Controllers (`app/Http/Controllers/`):** 52 controllers (`4,315` lines total):
  - `SuperAdmin\` (11 controllers)
  - `Company\` (33 controllers)
  - `Auth\` (6 controllers)
  - Root (`Controller`, `PlanComparisonController`)
  - **API:** No dedicated API controllers; `routes/api.php` has 2 inline closures (`/user`, `/tenant/profile`).
- **Services (`app/Services/`):**
  - SaaS / Context: `CompanyContext`, `DomainContext`, `TenantContext`, `PlanLimitService`, `SubscriptionService`, `TenantProvisioningService`, `TenantStorageService`, `ErpLedgerService`.
  - ERP (`app/Services/Erp/`): `AssetDepreciationService`, `BankStatementService`, `CashInHandService`, `CreditDebitNoteService`, `ErpReportService`, `FinancePaymentService`, `GlAccountMapper`, `JournalPostingService`, `OrderWorkflowService`, `PurchaseReceivingService`, `StockLedgerService`, `WastageReturnService`.
- **Middleware (`app/Http/Middleware/`):** `ResolveDomain`, `EnsureSuperAdmin`, `EnsureTenantUser`, `ResolveCompanyContext`, `EnsureActiveSubscription`, `EnsureModuleEnabled`, `CheckPermission`.
- **Policies (`app/Policies/`):** Only 2 (`CompanyPolicy`, `TenantUserPolicy`).
- **Form Requests (`app/Http/Requests/`):** Only 1 (`Auth/LoginRequest`).
- **Jobs & Notifications:** 5 Jobs (`TenantAwareJob` + 4 scheduled/alert jobs), 5 Notification classes. No Events/Listeners.

### 1.2 Frontend Layer Inventory
- **Vite Entrypoints (`vite.config.js`):** `resources/css/app.css` (1,434 lines), `resources/js/app.js`.
- **JavaScript (`resources/js/`):** `app.js`, `ui/` (`combobox`, `dialog`, `dropdown`, `floating`, `index`, `select`), `components/calendar/`, `components/chart/`, `components/maps/world-map.js`.
- **Blade Views (`resources/views/`):**
  - `layouts/` (`app`, `fullscreen-layout`, `sidebar`, `app-header`, `head-meta`, `backdrop`)
  - `components/` and duplicated `components/ui/`
  - `admin/` (Super Admin views)
  - `company/` (Company ERP views)
  - `auth/`, `plans/`

---

## 2. Critical Architectural & RBAC Findings

### 2.1 RBAC & Permission System Gaps
1. **Company-Level Roles Missing (`roles`, `user_roles`):**
   - `roles` table (`2026_12_14_110011_create_roles_table.php`) only has `tenant_id`, lacking `company_id`, `status`, and `created_by`. Unique key is `['tenant_id', 'slug']`, preventing Company A and Company B under the same Tenant from having independent roles.
   - `user_roles` (`2026_12_14_110014_create_user_roles_table.php`) lacks `company_id`, so a user cannot hold independent multi-role assignments per company.
2. **Permission Enforcement Effectively Disabled:**
   - `CheckPermission` is aliased as `permission` in `bootstrap/app.php`, but **no route in `routes/web.php` or `routes/api.php` applies `permission:` middleware**.
   - Only 2 Policies exist; 31 Company controllers and 11 SuperAdmin controllers have no Policy enforcement.
3. **Broken Role & Permission Checks:**
   - `CompanyPolicy.php` checks `$user->hasRole('tenant_admin')` and `$user->hasPermission('settings.update')`, whereas `TenantProvisioningService` seeds `'company-admin'` and `permissions.action` only allows `['view', 'create', 'edit', 'delete', 'approve', 'export']`.
   - `User::hasRole()` and `User::hasPermission()` only query `user_roles` globally, ignoring `CompanyContext`, `company_user.role_id`, `tenant_user.role_id`, and subscription module entitlements.
4. **Incomplete User & Store Assignment:**
   - `UserController::store()` attaches `user_roles` and `tenant_user` but **never attaches `company_user`**.
   - `UserController::update()` runs `$user->roles()->sync(...)` globally, wiping roles across other tenants/companies.
   - `site_user` exists, but **no `warehouse_user` / store access pivot table exists** for assigning stores/warehouses to users.
5. **Static Sidebar Navigation:**
   - `app/Helpers/MenuHelper.php` renders all Company ERP menu items unconditionally without checking `Permission` or active `SubscriptionPlan` modules.

### 2.2 Tenant & Company Isolation Findings
1. **`BelongsToCompany` (`app/Models/Concerns/BelongsToCompany.php:23-25`):** Uses `->orWhereNull($col)`, allowing records with `company_id = NULL` to leak across companies in the same tenant.
2. **Cross-Company Validation Gaps:** `OrderController`, `ProductController`, and `WarehouseController` scope `Rule::exists(...)` by `tenant_id` without `company_id`, allowing cross-company ID references within the same tenant.
3. **`TenantUserPolicy` & `UserController::index()`:** Inspect `users.tenant_id` directly instead of `TenantContext` / `tenant_user` memberships, breaking multi-tenant user management.
4. **`ResolveCompanyContext` Fallback:** Automatically attaches tenant users without `company_user` rows to the default company, bypassing explicit company membership restrictions.

### 2.3 Hardcoded Business Logic
- `TenantProvisioningService::seedDefaultRoles()` hardcodes role definitions inline instead of using a centralized config/seeder/catalog.
- `PlanLimitService`, `UserController`, and `DashboardController` scatter raw `where('is_super_admin', false)` and status string literals instead of Enums/scopes.
- `CompanyPolicy` hardcodes `'tenant_admin'` and `'settings.update'`.
