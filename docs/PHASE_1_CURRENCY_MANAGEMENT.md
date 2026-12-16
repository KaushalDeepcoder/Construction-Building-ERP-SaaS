# Phase 1: Multi-Currency Management

## Database Architecture
- `currencies` (Master table): `id`, `code` (unique ISO 4217), `name`, `symbol`, `decimal_places`, `is_active`.
- `company_currencies` (Company mapping): `id`, `tenant_id`, `company_id`, `currency_id`, `exchange_rate` (`decimal(18,6)`), `is_default`, `is_active`.

## Business Rules (`App\Services\CurrencyService`)
1. Every provisioned company is initialized with a default currency (`USD` by default).
2. A company can enable multiple currencies from the `currencies` master table.
3. Setting a default currency requires that currency to be enabled (`is_active = true`) for that company.
4. Default currency cannot be disabled; another default must be selected first.
5. Any currency referenced by `sites.budget_currency_code` or `site_budgets.currency_code` cannot be disabled.
6. Changing the default currency or exchange rates never retroactively modifies historical site budgets or transactions.

## Formatting & Future Module Integration
- Use `App\Support\Money::format($amount, $currencyCode, $company)` or `CurrencyService::format(...)`.
- Future modules (`purchases`, `orders`, `expenses`, `payments`, `supplier_payments`, `customer_payments`, `cash_in_hand`, `invoices`, `reports`) should store both the numeric amount, `currency_code`, and `exchange_rate` snapshot at transaction time.
