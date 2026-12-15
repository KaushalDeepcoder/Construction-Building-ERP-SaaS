# Security & Multi-Tenant Isolation Standards

1. **Strict Company & Tenant Scoping:** `BelongsToCompany` scopes queries strictly by `company_id = CompanyContext::getCompanyId()` (no `orWhereNull` cross-company fallback).
2. **Backend Route & Policy Enforcement:** Every Company ERP route enforces `auth`, `tenant.user`, `company.context`, `subscription.active`, `module:<key>` (when applicable), and `permission:<module>.<action>`.
3. **No Privilege Escalation:** Actors cannot create roles or assign permissions/roles containing capabilities they do not hold or outside the tenant's active subscription plan.
4. **Immediate Access Revocation:** Role, permission, and membership mutations invalidate `PermissionService` caches immediately without requiring logout.
5. **Cross-Company & Cross-Tenant Protection:** Form Requests scope `Rule::exists(...)` by active `company_id`; Policies verify `company_id === CompanyContext::getCompanyId()`.
6. **Subscription Enforcement:** Expired or inactive companies are logged out via `EnsureActiveSubscription` and blocked at login via `AuthenticatedSessionController` until renewed by Super Admin.
