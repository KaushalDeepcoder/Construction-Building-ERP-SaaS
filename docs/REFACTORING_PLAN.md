# Enterprise SaaS Refactoring Plan

**Project Path:** `/var/www/html/Construction-Building-ERP-SaaS`  
**Constraint:** Non-destructive incremental refactoring; all existing features and TailAdmin UI preserved; PHPUnit suite passes after every phase.

---

## Phase-by-Phase Execution Roadmap

### Phase 2: Company-Wise Dynamic Role & Permission System
1. **Database Migrations (Additive, Non-Destructive):**
   - Add `company_id`, `status` (`active`/`inactive`), and `created_by` to `roles`; backfill `company_id` from each tenant's default company and update unique index to `['company_id', 'slug']`.
   - Widen `permissions.action` from restrictive `enum` to `string(50)` so all ERP actions (`view`, `create`, `edit`, `delete`, `approve`, `reject`, `export`, `assign_permissions`, etc.) are supported cleanly.
   - Add `company_id` to `user_roles` (backfilling from default company) and update unique index to `['company_id', 'user_id', 'role_id']` so users can hold multiple independent roles per company.
   - Create `warehouse_user` (`tenant_id`, `company_id`, `warehouse_id`, `user_id`, unique `['warehouse_id', 'user_id']`) alongside existing `site_user`.
2. **Permission Catalog & Synchronization Service (`app/Services/Authorization/PermissionCatalogService.php`):**
   - Define structured `module.action` permissions derived from all actual ERP modules and supported actions, plus platform/company scope metadata and subscription module mapping.
   - Seed/sync permissions idempotently (`PermissionSeeder` + `PermissionCatalogService::sync()`).
3. **Centralized Permission Resolution & Caching (`app/Services/Authorization/PermissionService.php`):**
   - Aggregate permissions across all active roles assigned to the user in the **active company** (`user_roles` scoped by `company_id` + `company_user.role_id` fallback, or `tenant_user` when applicable).
   - Intersect with active `SubscriptionPlan` module entitlements before granting effective access.
   - Cache per `(user_id, company_id)` and invalidate immediately on role, permission, membership, or subscription updates (takes effect without re-logout).
   - Prevent privilege escalation: users cannot assign roles/permissions they do not hold or exceed subscription entitlements, and cannot escalate their own privileges.
   - Protect system roles (`is_system = true`) from deletion and slug mutation.
4. **Role & Permission Management UI + User Management (`Settings → Roles & Permissions`):**
   - Full Role CRUD (`RoleController`): List, Create, View, Edit, Duplicate, Activate/Deactivate, Delete (system roles protected), Assign Permissions, Assign Users to Roles.
   - Enterprise Permission Matrix UI: Grouped by module, with Select All, Select All for Module, Clear Module, Expand/Collapse Module, Permission Search, and Save.
   - Enhanced User Management (`UserController`): Create/Edit/Activate/Deactivate Company User, Multi-role assignment, Site assignment (`site_user`), Store/Warehouse assignment (`warehouse_user`), Company membership (`company_user`), View effective permissions.
5. **Backend Authorization & Dynamic Sidebar:**
   - Register `permission:` middleware (`CheckPermission`) across Company routes and enforce Policies / Form Requests / Services.
   - Update `MenuHelper.php` to dynamically filter sidebar items by active subscription modules AND user effective permissions (`module.view`), and hide unauthorized Create/Edit/Delete buttons in views while enforcing independently on the backend.

### Phase 3: Standard SaaS Code Structure
- Add `app/Enums/` (`RoleStatus`, `TenantStatus`, `SubscriptionStatus`, `OrderStatus`, `InvoiceStatus`, etc.) for stable internal statuses.
- Add `app/Http/Requests/Company/` and `app/Http/Requests/SuperAdmin/` Form Requests to eliminate duplicated inline validation in large controllers (`CompanyManagementController`, `UserController`, `RoleController`, `ProductController`, `TenantController`, `DomainController`, `SubscriptionPlanController`).
- Extract `RoleService`, `CompanyUserService`, and `TenantBrandingService` to keep controllers thin.

### Phase 4: Blade, CSS & JavaScript Separation
- Create organized CSS partials (`resources/css/components/`, `resources/css/layouts/`, `resources/css/pages/`) imported cleanly into `resources/css/app.css` (removing `app.css.backup` and `[x-cloak]` `<style>` tags from layouts).
- Create modular JS (`resources/js/components/image-preview.js`, `confirmation.js`, `store-init.js`, `resources/js/modules/roles/permissions.js`, `resources/js/modules/products/form.js`) imported in `resources/js/app.js`.
- Remove all inline `<script>`, `onclick=`, `onchange=`, `onsubmit=`, and inline `<style>` from application Blade files (`layouts/app.blade.php`, `layouts/fullscreen-layout.blade.php`, `admin/tenants/*`, `company/products/*`, `admin/domains/*`, etc.).
- Move Blade brand/menu queries into a View Composer / `TenantBrandingService` (`app/Services/SaaS/BrandingService.php`).

### Phase 5–6: Remove Hardcoded Logic & Reusable UI Components
- Create reusable Blade components under `resources/views/components/erp/` (`page-header`, `alert-banner`, `data-table`, `empty-state`, `status-badge`, `filter-bar`, `pagination`, `confirm-form`, `image-upload`).
- Refactor `admin/` and `company/` views to use shared components consistently.

### Phase 7–10: Security Hardening, Tests, Documentation & Validation
- Fix `BelongsToCompany` (`orWhereNull` removal) and `Rule::exists` `company_id` scoping.
- Add comprehensive RBAC, Architecture, and Multi-Tenant isolation tests.
- Write all 7 Phase 9 docs and run full Phase 10 validation (`optimize:clear`, `migrate:status`, `route:list`, `php artisan test`, `npm run build`, `view:cache`).
