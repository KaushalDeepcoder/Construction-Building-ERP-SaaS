# Phase 1: Customer Management Module

## Model & Relationships (`App\Models\Customer`)
- Scoped by `BelongsToTenant` and `BelongsToCompany`.
- Many-to-many with `Site` via `site_customer` pivot (`sites()`).
- Backward-compatible `primarySites()` (`HasMany` via `sites.customer_id`).
- Future-ready links: `orders()`, `salesInvoices()`.

## Features & Validation
- Dedicated Form Requests: `StoreCustomerRequest`, `UpdateCustomerRequest`.
- Company-scoped uniqueness on `code` and `email` (when provided).
- Phone regex validation (`7-20` chars), `name` required, `tax_number`, `address`, `notes`, `opening_balance`, `is_active`.
- Listing (`CustomerController@index`): search (`name`, `code`, `email`, `phone`, `tax_number`), status filter, column sorting, pagination.
- Status toggle (`PATCH /app/customers/{customer}/toggle-status`).
- Safe deletion (`CustomerController@destroy`): blocks deletion if customer is assigned to any site or has orders/invoices.

## Permissions
- `customers.view`, `customers.create`, `customers.edit`, `customers.delete`.
