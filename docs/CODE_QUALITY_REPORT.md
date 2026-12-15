# Code Quality & Frontend Separation Report

**Project Path:** `/var/www/html/Construction-Building-ERP-SaaS`

---

## 1. Controller & Validation Quality

### 1.1 Large Controllers (>150 Lines)
| Controller | Lines | Primary Issues |
|---|---|---|
| `Company\ProductController` | 264 | Inline validation, direct stock/image/material persistence in controller |
| `SuperAdmin\TenantController` | 231 | Inline validation, logo storage + default company sync in controller |
| `SuperAdmin\DomainController` | 206 | Inline validation, domain-tenant/company sync in controller |
| `SuperAdmin\SubscriptionPlanController` | 192 | Inline validation, module/limit array mapping in controller |
| `SuperAdmin\SubscriptionController` | 180 | Inline validation, status/plan orchestration |
| `Company\OrderController` | 164 | Inline validation without `company_id` scope on `exists` rules |
| `Company\UserController` | 162 | Duplicated validation, missing `company_user` / `site_user` / `warehouse_user` sync |
| `Company\CompanyManagementController` | 157 | 18 validation rules duplicated between `store()` and `update()` |

### 1.2 Missing Form Requests
- **55 inline `$request->validate(...)` calls** across controllers; only `Auth/LoginRequest` exists under `app/Http/Requests/`.

---

## 2. Blade, CSS & JavaScript Separation Violations

### 2.1 Inline `<script>` Blocks in Blade
- `resources/views/layouts/app.blade.php` (lines `5-9`, `26-121`, `124-136`) — RTL init, `Alpine.store('theme')`, `Alpine.store('sidebar')`, dark-mode flash guard.
- `resources/views/layouts/fullscreen-layout.blade.php` (lines `5-9`, `27-121`, `130-140`) — Duplicated copies of the above.
- `resources/views/company/products/create.blade.php` (`165-192`) & `edit.blade.php` (`152-167`) — Duplicated `previewProductImages()` + `addMaterialRow()`.
- `resources/views/admin/tenants/create.blade.php` (`81-95`) & `edit.blade.php` (`69-83`) — Duplicated `previewTenantLogo()`.

### 2.2 Inline Event Handlers (`onclick=`, `onchange=`, `onsubmit=`)
- `resources/views/company/products/create.blade.php` (`107`, `118`)
- `resources/views/company/products/edit.blade.php` (`109`)
- `resources/views/admin/tenants/create.blade.php` (`19`) & `edit.blade.php` (`26`)
- `resources/views/admin/tenants/index.blade.php` (`66`) & `show.blade.php` (`23`)
- `resources/views/admin/domains/index.blade.php` (`37`)
- `resources/views/admin/subscriptions/show.blade.php` (`20`)
- `resources/views/admin/invoices/show.blade.php` (`28`) & `pdf.blade.php` (`18`)

### 2.3 Inline `<style>` & `style="..."` Attributes
- `resources/views/layouts/app.blade.php` (`20-24`), `fullscreen-layout.blade.php` (`21-25`), `backdrop.blade.php` (`5-9`) — `[x-cloak]` style tags (can live in `resources/css/app.css`).
- `resources/views/admin/invoices/pdf.blade.php` (`6-14`, plus inline `style=` on `17-27`) — Note: DomPDF/print views require self-contained CSS, so print styles should be cleanly isolated.
- `resources/views/welcome.blade.php` (`17-19` fallback style, inline SVG `style=`).
- `resources/css/app.css.backup` — Stale backup file in `resources/css/`.

### 2.4 Business Logic & DB Queries Inside Blade
- `resources/views/layouts/sidebar.blade.php` & `app-header.blade.php` — Duplicate `PlatformSetting`, `CompanyContext`, `TenantContext` branding resolution.
- `resources/views/components/header/user-dropdown.blade.php:41` — Direct Eloquent query `auth()->user()->activeTenants()->count() > 1`.
- `resources/views/company/products/create.blade.php` & `edit.blade.php` — Stock/store mapping computed in `@php` blocks.
- `resources/views/admin/domains/index.blade.php:23-25` — Count aggregation in `@forelse`.
- `resources/views/company/billing/index.blade.php:59` — Collection filtering in view.

### 2.5 Duplicated UI Markup
- **33+ views** duplicate raw Tailwind table wrappers (`overflow-x-auto rounded-2xl border ...`).
- **40+ views** duplicate raw status/error alert banners instead of `<x-ui.alert>`.
- **35+ `@forelse` blocks** duplicate raw empty-state `<tr><td colspan="...">` rows.
- **16 index views** duplicate raw pagination wrappers.
- `resources/views/components/` and `resources/views/components/ui/` contain duplicated TailAdmin primitive components.
