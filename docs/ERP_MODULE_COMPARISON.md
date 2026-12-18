# Existing ERP ↔ SaaS Module Comparison

Status is based on source presence and route/service inspection, not solely on menu visibility. “Partial” means the module exists but parity or correct SaaS isolation/workflow is not established.

| Module | Existing ERP reference | SaaS target | Status / key work |
|---|---|---|---|
| Tenant, subscriptions, domains | Single database with company-aware behavior | tenants, subscriptions, domains, memberships | SaaS-specific foundation implemented; verify every business query and membership edge |
| Companies, settings, users, roles | Company + moderator, company-specific modules | Company, company_user, tenant_user, role/permission | Partial; field mapping and company-scoped role/site access need end-to-end authorization checks |
| Sites, customers | Site/customer operational relationships | Site/customer controllers, models, views | Partial; improve customer-site/supervisor linkage and company-scoped foreign validation |
| Suppliers, categories, units, products/materials | Rich supplier and product/material catalog, conversions/images | SaaS supplier/product/material/category/unit | Partial; warehouse fields and legacy catalog/product distinctions remain |
| Inventory/site stock | Site stock and store stock ledgers | Legacy warehouse ledger plus new SiteStockBalance + StockMovement | Partial migration; new site-owned postings cover transactions with a site while warehouse-only history stays legacy |
| Stock transfer | Store transfer, site transfer, inter-company transfer | SiteStockTransfer/item workflow plus legacy WarehouseTransfer data/routes | Site workflow implemented: approval, dispatch, receipt, rejection, cancellation; legacy exact site lifecycle and partial receipt remain under verification |
| Purchase/receiving | Product purchases, items, receiving, generated order links | Purchase, PurchaseItem, receiving and purchase-to-order services | Partial; site + warehouse coexist and currency snapshot contract needs review |
| Orders/LPO/delivery | Orders, LPOs, transport/delivery and site deductions | Orders/items and workflow service | Partial; inspect full status mapping, item stock source and legacy feature omissions |
| Wastage/returns | Site, store and order return paths | Wastage, order return and service | Partial; location context remains warehouse-centric in inventory posting |
| Quotations/aluminium/CPO | Quotation lifecycle, revisions/follow-ups/PDFs, frame tools, CPO | No equivalent modules identified in SaaS inventory | Missing (potential plan modules); map before accepting parity |
| Invoices/sales | Sales invoice, settlements and related commercial documents | SalesInvoice, Sale, invoice settlement | Partial; currency and order/quotation/CPO relationships need validation |
| Expenses/payments | Expense and unified finance payments | Expense, ErpPayment/FinancePayment, payment services | Partial; shared payment abstraction and base-currency preservation need proof |
| Cash/bank/accounting | Cash, bank statements, GL/journals, opening balances, withholding | Cash, bank, statement, GL/journal, ledger models/services | Partial; verify posting parity, currency separation and statement/ledger consistency |
| Credit/debit notes | Workflow, items, audits, posting and settlement | Note models/service | Partial; verify full statuses, idempotency and financial/currency impact |
| Budgets/assets | Site budget, assets/depreciation | SiteBudget, CompanyAsset, depreciation service | Partial; site budget currency and actual-cost conversion need verification |
| Reports/exports | Broad stock/operations/customer/supplier/accounting reports and exports | ReportController + ErpReportService and views | Partial; inventory listed in `ERP_REPORT_INVENTORY.md`; filter/export parity gaps remain |
| API/mobile | API v1 site/store/transport/wastage/quotation/report endpoints | Small API route surface | Missing/partial; determine product requirement before porting endpoints |
| Notifications/jobs/schedules | Operational notifications, report/image jobs and scheduled follow-up | SaaS billing/alerts jobs and ERP notifications | Partial; compare event coverage, retry semantics and operational notification needs |
| Warehouse/store admin | Active warehouse module in old ERP | Warehouse CRUD, assignment and transfers | Present in SaaS but requested business direction is Site-centric; preserve legacy records while transitioning |

## Prioritized implementation gaps

1. Correct company boundary and context enforcement, including all foreign keys accepted from requests.
2. Decide and document canonical site stock ledger while retaining legacy warehouse references for history.
3. Implement explicit site transfer lifecycle with paired, idempotent ledger movements.
4. Establish common financial transaction currency/base-currency fields and eliminate silent fallback rates.
5. Complete transaction and report currency aggregation.
6. Map legacy status, field, and relationship behavior module by module before porting absent modules.
7. Apply route and site permission matrix, then frontend compliance and performance review.

Field-level map source: existing [ERP field mapping](ERP_FIELD_MAPPING.md) and [legacy migration plan](ERP_SAAS_MIGRATION_PLAN.md); these are starting points and must be checked against live migrations/models.
