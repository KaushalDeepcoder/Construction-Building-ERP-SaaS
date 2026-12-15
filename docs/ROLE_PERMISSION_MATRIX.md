# Role & Permission Matrix

Authoritative source: `App\Services\Authorization\PermissionCatalogService::definitions()`

| Module | Subscription Key | Supported Actions (`module.action`) |
|---|---|---|
| Dashboard | *(Core)* | `dashboard.view` |
| Sites / Projects | `sites` | `sites.view`, `sites.create`, `sites.edit`, `sites.delete`, `sites.export` |
| Site Budgets | `budgets` | `site_budgets.view`, `site_budgets.create`, `site_budgets.edit` |
| Customers | `customers` | `customers.view`, `customers.create`, `customers.edit`, `customers.delete` |
| Suppliers | `suppliers` | `suppliers.view`, `suppliers.create`, `suppliers.edit`, `suppliers.delete` |
| Products | `products` | `products.view`, `products.create`, `products.edit`, `products.delete` |
| Materials | `products` | `materials.view`, `materials.create`, `materials.edit`, `materials.delete` |
| Categories | `products` | `categories.view`, `categories.create`, `categories.delete` |
| Units | `products` | `units.view`, `units.create`, `units.delete` |
| Warehouses / Stores | `warehouses` | `warehouses.view`, `warehouses.create`, `warehouses.delete` |
| Inventory & Transfers | `inventory` | `inventory.view`, `inventory.edit` |
| Purchases & Returns | `purchases` | `purchases.view`, `purchases.create`, `purchases.edit`, `purchases.approve` |
| Orders & LPOs | `sales` | `orders.view`, `orders.create`, `orders.edit`, `orders.delete`, `orders.approve`, `orders.reject` |
| Sales & Returns | `sales` | `sales.view`, `sales.create` |
| Invoices | `sales` | `invoices.view`, `invoices.create`, `invoices.approve`, `invoices.export` |
| Wastage | `wastage` | `wastage.view`, `wastage.create` |
| Expenses | `expenses` | `expenses.view`, `expenses.create` |
| Accounts & Bank | `accounting` | `accounts.view`, `accounts.create`, `accounts.edit`, `accounts.approve` |
| Payments & Statements | `payments` | `payments.view`, `payments.create` |
| Reports & Analytics | `reports` | `reports.view`, `reports.export` |
| Users | *(Core)* | `users.view`, `users.create`, `users.edit`, `users.delete` |
| Roles & Permissions | *(Core)* | `roles.view`, `roles.create`, `roles.edit`, `roles.delete`, `roles.assign_permissions` |
| Company Settings | *(Core)* | `settings.view`, `settings.edit` |
| Operating Companies | *(Core)* | `companies.view`, `companies.create`, `companies.edit`, `companies.delete` |
| Support Tickets | *(Core)* | `support.view`, `support.create` |
