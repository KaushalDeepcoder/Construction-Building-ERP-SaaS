# Code Structure & Conventions

## Directory Layout
- `app/Enums/`: PHP backed enums for stable statuses (`RoleStatus`).
- `app/Http/Controllers/`: Thin HTTP controllers (`SuperAdmin/`, `Company/`, `Auth/`) delegating validation to Form Requests and business logic to Services.
- `app/Http/Requests/`: Dedicated Form Request classes (`Company/StoreRoleRequest`, `UpdateRoleRequest`, `SyncRolePermissionsRequest`, `StoreCompanyUserRequest`, `UpdateCompanyUserRequest`, `Auth/LoginRequest`).
- `app/Policies/`: Resource authorization (`RolePolicy`, `TenantUserPolicy`, `CompanyPolicy`).
- `app/Services/`:
  - `Authorization/`: `PermissionCatalogService`, `PermissionService`, `RoleService`
  - `Company/`: `CompanyUserService`
  - `Erp/`: Inventory, Purchasing, Orders, Finance, Reports services
  - SaaS core: `TenantProvisioningService`, `SubscriptionService`, `PlanLimitService`, `TenantContext`, `CompanyContext`, `DomainContext`
- `resources/css/components/`: Modular CSS partials (`erp.css`) imported into `resources/css/app.css`.
- `resources/js/components/` & `resources/js/modules/`: Modular JS (`store-init.js`, `image-preview.js`, `confirmation.js`, `modules/roles/permissions.js`, `modules/products/form.js`) bundled by Vite via `resources/js/app.js`.
- `resources/views/components/erp/`: Shared ERP UI Blade components.
