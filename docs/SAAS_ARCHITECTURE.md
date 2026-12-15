# SaaS Architecture — Construction Building ERP SaaS

## 1. Three-Tier Multi-Tenant Hierarchy
1. **SaaS Platform Super Admin (`/admin/*`):** Manages Tenants, Operating Companies, Domains, Subscription Plans, Subscriptions, Payments, Invoices, Platform Settings, Reports, and Support Tickets.
2. **Tenant (`tenants`):** SaaS workspace/subscription account owning subscriptions, billing, users (`tenant_user`), domains (`domain_tenant`), and one or more Operating Companies.
3. **Company (`companies`):** Operating business entity under a Tenant (`company_id`). All ERP master data, transactions, inventory, finance, roles (`roles.company_id`), and site/store assignments are strictly isolated by `company_id`.

## 2. Request Lifecycle & Middleware Pipeline
1. `ResolveDomain` (`resolve.domain`): Normalizes host, verifies custom/shared domain status, binds `DomainContext`.
2. `auth`: Standard Laravel session/Sanctum authentication; `AuthenticatedSessionController` blocks Company logins if no authorized tenant has a usable (`trial` or `active`) subscription.
3. `EnsureTenantUser` (`tenant.user`): Resolves active Tenant membership (intersected with `DomainContext`), sets `TenantContext`.
4. `ResolveCompanyContext` (`company.context`): Resolves active Operating Company membership (intersected with `company_domain` if mapped), sets `CompanyContext`.
5. `EnsureActiveSubscription` (`subscription.active`): Logs out and redirects to `/login` if tenant/subscription is expired or inactive.
6. `EnsureModuleEnabled` (`module:<key>`): Enforces plan module entitlements.
7. `CheckPermission` (`permission:<slug>`): Enforces company-scoped dynamic RBAC via `PermissionService`.
