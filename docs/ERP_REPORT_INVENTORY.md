# ERP Report Inventory and SaaS Parity

The legacy reference report list is sourced from `docs/ERP_MODULE_INVENTORY.md`, existing `docs/ERP_REPORTS_AND_FILTERS.md`, export classes, and report services. This table tracks required parity; “present” means a SaaS route/service/view was identified, not that calculations or filters passed validation.

| Report | Legacy evidence | SaaS status | Required verification |
|---|---|---|---|
| Stock / stock entries | Stock report, entries, export | Partial | Site-ledger source, date/site/product filters, reconciliation |
| Current stock | Current stock report | Partial | Same unit/location identity as ledger |
| Low stock | Current/low stock report | Partial | Company/site thresholds and permissions |
| Stock movements | Stock entries/export | Partial | Immutable movement filters and reference |
| Site-wise stock | Site transfer/report areas | Gap/partial | Site as primary inventory owner |
| Site transfer report | Site transfer API/form | Gap | Transfer status and both endpoint sites |
| Wastage | Wastage report/export | Partial | Site/store legacy type and approved adjustment |
| Return | Return report/export | Partial | Return type/status and ledger impact |
| Site-wise orders | Order site-wise report/PDF/Excel | Partial | Same filters and calculations across formats |
| Site products | Site total product report/export | Partial | Sales/stock semantics explicitly defined |
| Most ordered material | Dedicated report service | Gap/partial | Product/material mapping and date filters |
| Supplier purchase | Supplier purchase reports | Partial | Currency grouping and settlement inclusion |
| Supplier outstanding | Creditor report/statements | Partial | Ledger-derived balances and as-of date |
| Customer-wise/outstanding | Customer-wise, debtor report/statements | Partial | Invoice/payment/credit-note linkage |
| Purchase report | Purchase list/report | Partial | Receiving state, site and currency totals |
| Order report | Daily orders and order reports | Partial | Lifecycle status and date boundaries |
| Expense report | Expense/account reports | Partial | Site, category, payment and currency |
| Customer/supplier payment | Finance payment reports/statements | Partial | Confirmed/reversed states and currency |
| Cash in hand | Cash report and account screens | Partial | Site/user/currency distinct balances |
| Bank transactions/statements | Bank statement reports | Partial | Reconciliation state and currency |
| Site budget vs actual | Site budget P&L service | Partial | Base currency and cost-head matching |
| Company financial overview / P&L | Account overview, P&L | Partial | Journal source of truth and base currency |
| Account overview / trial balance / balance sheet | Legacy accounting modules | Partial/missing screens | Opening balances and GL reconciliation |
| Customer/supplier statement | Party statements | Partial | As-of balance, notes, settlements and currency |
| Bank statement | Statement models/import/confirm | Partial | Opening, cleared, closing and reconciliation |
| Credit/debit notes | Note reports | Partial | Approved postings and audit trail |
| Quotations, aluminium, CPO, delivery, withholding | Legacy module/report screens | Missing from SaaS inventory | Decide SaaS plan scope and port from verified source |
| Daily orders, island stock, specialized exports | Legacy report inventory | Missing or specialized | Preserve only where business requires; map company-specific rules |

## Required report contract

Every report must scope by server-resolved tenant/company and permitted sites. Add only relevant filters, paginate screen results, and share a query/calculation source among HTML, print, CSV, PDF and Excel. For financial results show original currency groups, saved exchange rate and base-currency equivalent; never sum raw amounts across currencies. Export authorization must be independent of menu visibility.

## Legacy exports found

Existing audit records 9 export classes, including stock, stock entries, wastage, returns, site-wise orders, site total products, daily orders, quotation materials and aluminium frame materials. Recheck live inventory before porting. SaaS export parity has not been demonstrated.
