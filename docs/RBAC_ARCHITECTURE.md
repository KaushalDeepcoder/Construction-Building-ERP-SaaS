# RBAC Architecture — Company-Wise Dynamic Roles & Permissions

## 1. Core Principles
- **Company-Scoped Roles (`roles.company_id`):** Every company under a tenant has its own independent roles (`unique(['company_id', 'slug'])`). Company A roles never affect Company B.
- **Per-Company Multi-Role Assignments (`user_roles.company_id`):** A user can belong to multiple companies with completely different roles in each (`unique(['company_id', 'user_id', 'role_id'])`).
- **Structured Permissions (`module.action`):** Defined in `App\Services\Authorization\PermissionCatalogService` and synchronized to `permissions`.
- **Site & Store Access (`site_user`, `warehouse_user`):** Users can be restricted to specific sites and warehouses/stores within a company.

## 2. Permission Resolution Rules (`App\Services\Authorization\PermissionService`)
1. Super Admins bypass company permission checks on `/admin/*`; Company endpoints strictly evaluate active `CompanyContext` + `TenantContext`.
2. Revoked `company_user` membership immediately returns an empty permission set.
3. Multiple active roles (`roles.status = 'active'`) assigned to the user in the active company are aggregated via **union**.
4. Subscription plan module entitlements are **intersected** before granting effective access.
5. Effective permissions are cached per `(user_id, company_id)` and invalidated immediately on role, permission, membership, or subscription updates (no logout required).
6. Privilege escalation is blocked via `PermissionService::canAssignPermissions()` and `canAssignRoles()`.
7. System roles (`is_system = true`) cannot be deleted or deactivated.
