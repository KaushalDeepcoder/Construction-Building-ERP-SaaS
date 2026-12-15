# Development Guidelines

## Adding a New ERP Module
1. Create migration with `tenant_id`, `company_id`, foreign keys, and composite indexes.
2. Create Model using `BelongsToCompany` and `BelongsToTenant`.
3. Add module definition + actions in `App\Services\Authorization\PermissionCatalogService::definitions()` and run `sync()`.
4. Add routes in `routes/web.php` inside `subscription.active`, `module:<key>`, and `permission:<module>.<action>` middleware.
5. Add sidebar entry in `App\Helpers\MenuHelper` with `permission` and `module` keys.
6. Build views using `<x-erp.*>` components and check `$user->hasPermission(...)` for Create/Edit/Delete buttons.

## Adding a New Permission
1. Add the action to `PermissionCatalogService::definitions()`.
2. Run `app(PermissionCatalogService::class)->sync()` (or `TenantProvisioningService`).
3. Apply `permission:<module>.<action>` on the route and Policy/FormRequest.

## Creating a New Reusable UI Component
1. Create `resources/views/components/erp/<name>.blade.php` using `@props([...])` and TailAdmin design tokens.
2. If JS behavior is needed, add an ES module under `resources/js/components/` using `data-*` selectors and initialize in `resources/js/app.js`.
3. Run `npm run build` and `php artisan view:cache`.
