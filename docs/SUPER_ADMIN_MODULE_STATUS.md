# Super Admin Panel — Module Status Matrix (Post-Implementation)

Project: `/var/www/html/Construction-Building-ERP-SaaS`
Updated: 2026-12-15

| # | Module | Status | Routes / Controller | Summary |
|---|---|---|---|---|
| A | **Dashboard** | **COMPLETE** | `SuperAdmin\DashboardController@index` | All 9 KPIs and recent lists query real DB records. |
| B | **Companies / Tenants Management** | **COMPLETE** | `SuperAdmin\TenantController` | Tenant CRUD, search/status filter, pagination, status transitions, **company logo upload/preview/replace/remove**, sub-`companies` display on `tenants.show`, safe `destroy()` dependency check, and `AuditLog` entries. |
| C | **Domain Management** | **COMPLETE** | `SuperAdmin\DomainController` | Domain CRUD, verification token, `verify()`, `domain_tenant` & **`company_domain`** many-to-many mapping in `domains.show`, `destroy()`, and `ResolveDomain` middleware. |
| D | **Subscription Plans** | **COMPLETE** | `SuperAdmin\SubscriptionPlanController` | Dynamic plans, monthly/yearly pricing, trial days, limits, `plan_modules`, `toggleStatus()`, and safe `destroy()`. |
| E | **Subscriptions** | **COMPLETE** | `SuperAdmin\SubscriptionController` | Listing, filtering, creating (via `SubscriptionService::generateInvoice()`), `updateStatus()`, **`changePlan()`** (upgrade/downgrade), and **`renew()`**. |
| F | **Subscription Payments** | **COMPLETE** | `SuperAdmin\PaymentController` + `SubscriptionService` | Listing, search/filter, detail view, duplicate-approval guard, `approvePayment()`, and `rejectPayment()`. |
| G | **Subscription Invoices** | **COMPLETE** | `SuperAdmin\InvoiceController` | Listing, search/filter, detail view, **printable PDF view (`admin.invoices.print`)**, synchronized `markPaid()` (creates approved payment + activates subscription), and `void()`. |
| H | **Platform SaaS Reports** | **COMPLETE** | `SuperAdmin\ReportController@index` | Date-range (`from`/`to`) & status filters, approved/pending/unpaid totals, Expiring Subscriptions (30-day) table, and **CSV export**. |
| I | **Platform Settings** | **COMPLETE** | `SuperAdmin\SettingController` | Saves `platform_name`, `support_email`, **`platform_logo`**, `contact_phone`, `contact_address`, `timezone`, `default_currency`, `invoice_prefix`, `tax_rate`, `default_trial_days`, notification toggles, and `AuditLog`. |
| J | **Support Management** | **COMPLETE** | `SuperAdmin\SupportController` + `Company\SupportTicketController` | Full ticket lifecycle (`open -> in_progress -> resolved -> closed`), Company-side `/app/support` creation/viewing, Super Admin reply & `AuditLog`. |
| K | **Super Admin Profile Management** | **COMPLETE** | `SuperAdmin\ProfileController` + `PasswordController` | `/admin/profile` for viewing/editing name, email, phone, avatar photo, password change, logout, and fixed header dropdown links. |
