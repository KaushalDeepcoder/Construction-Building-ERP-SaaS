# Super Admin Panel — Security Audit

Project: `/var/www/html/Construction-Building-ERP-SaaS`
Audit Date: 2026-12-15

---

## 1. Authentication, Authorization & Isolation Checks

| Check | Status | Evidence & Notes |
|---|---|---|
| **Super Admin Route Protection** | **PASS** | All `/admin/*` routes in `routes/web.php` (lines 63–97) are wrapped in `middleware(['auth', 'super.admin'])`. `EnsureSuperAdmin` checks `$user->isSuperAdmin()` (`is_super_admin === true && tenant_id === null`) and `$user->isActive()`, and clears `TenantContext`. |
| **Company User Blocked from `/admin/*`** | **PASS** | Verified in `Phase2AuthAndRbacTest` and `Phase3SuperAdminPanelTest`: non-super-admin users receive `403`. |
| **CSRF Protection** | **PASS** | All state-changing forms use `@csrf` and `web` middleware group includes `VerifyCsrfToken`. |
| **SQL Injection Prevention** | **PASS** | All Super Admin controllers use Eloquent query builder / parameterized bindings (`like`, `whereIn`, `Rule::in`). |
| **XSS Prevention** | **PASS** | Blade views use `{{ ... }}` escaping (except `MenuHelper::getIconSvg` static SVG constants). |
| **Mass Assignment Protection** | **PASS** | All models (`Tenant`, `Domain`, `SubscriptionPlan`, `Subscription`, `SubscriptionPayment`, `SubscriptionInvoice`, `PlatformSetting`, `SupportTicket`) define explicit `$fillable` arrays. |
| **File Upload Security** | **PASS (with note)** | Payment proof uploads in `SubscriptionService` validate mime/size (`mimes:jpg,jpeg,png,pdf|max:4096`) and store under `public` disk with tenant-scoped paths. |

---

## 2. Security & Governance Gaps Identified

1. **Missing Audit Logging in Super Admin Actions (`Medium`)**
   - **File:** `app/Http/Controllers/SuperAdmin/TenantController.php`, `SubscriptionController.php`, `DomainController.php`, `InvoiceController.php`, `SettingController.php`
   - **Problem:** Although `audit_logs` table and `AuditLog` model exist, **no Super Admin controller writes to `AuditLog`** on critical actions (tenant suspension/deletion, domain verification/attachment, invoice voiding, platform settings changes).
   - **Correction:** Record `AuditLog` entries on all Super Admin state-changing operations.

2. **Missing Confirmation Dialogs on Destructive Actions (`Low`)**
   - **File:** `resources/views/admin/tenants/index.blade.php`, `resources/views/admin/plans/index.blade.php`, `resources/views/admin/domains/show.blade.php`
   - **Problem:** Delete/void/status forms should consistently include confirmation prompts (`onsubmit="return confirm(...)"`) to prevent accidental destructive clicks.
   - **Correction:** Add confirmation prompts on delete, void, and suspend forms.

3. **Broken Header Profile / Settings Links for Super Admin (`High`)**
   - **File:** `resources/views/components/header/user-dropdown.blade.php`
   - **Problem:** Links to `/profile` (404) and `/app/settings` (403 when logged in as Super Admin).
   - **Correction:** Route Super Admin to `/admin/profile` and `/admin/settings`.
