# Full ERP Audit — Phase 0 Snapshot

**Audit date:** 2026-12-16  
**Target:** `/var/www/html/Construction-Building-ERP-SaaS`  
**Business reference (read-only):** `/var/www/html/Construction-Building-ERP`

## Scope and method

This is an evidence-based architecture and source inventory review, not a claim that every executable path or production data state has been exhaustively exercised. The target source inventory, routes, migrations, services, views, and existing project audits were inspected. The reference project was inspected read-only, including its model/service/module inventories and existing `docs/ERP_MODULE_INVENTORY.md`, `docs/ERP_RELATIONSHIPS.md`, `docs/ERP_SAAS_MIGRATION_PLAN.md`, and its stock transfer, site transfer, purchase, order, wastage/return, finance, reporting, and currency implementation areas. Existing source-project audit documents are reused as evidence and should be revalidated against the live source when implementation begins.

## Project inventory

### SaaS target

- Laravel application with 74 model files, 72 HTTP-related files, 27 services, 37 migrations, 337 Blade views, 39 JavaScript files, and 23 feature tests at this snapshot.
- Core layers include tenant/company context, company and tenant scoping concerns, authorization catalog/services, ERP ledger and domain services, and SaaS billing/subscription management.
- ERP features include sites, customers, suppliers, products/materials, purchases, orders/returns, wastage, warehouse transfers, expenses, cash, bank accounts/statements, invoices, notes, budgets, and reports.
- Routes are centralized in `routes/web.php`, with a small `routes/api.php`; API routes are not a complete parity surface.
- Existing project documentation includes architecture, workflows, relationships, field mappings, reports, currency, RBAC, and implementation plans. Several are stale or inconsistent with current source; see gaps below.

### Existing ERP reference

- Broad source inventory recorded in `docs/ERP_MODULE_INVENTORY.md`: 70 model files, 83 tables, 64 services, 9 export classes, 2 import classes, 17 active sidebar sections, and 2 scheduled tasks (counts are that document's inspected snapshot, not independently regenerated here).
- Domain extends beyond the SaaS target: site and store stock, site/store transfers, inter-company stock transfer, quotations, aluminium/frame generation, customer purchase orders, print notes, delivery/transport, opening balances, withholding registers, richer accounting, API v1, PDF/Excel exports, imports and queued jobs.
- Historical company-specific behavior and shared records exist in the reference. It is business evidence only; hardcoded company branches and global shared records are not suitable SaaS patterns.

## Architecture findings

### SaaS strengths

- Tenant and operating company are represented separately, with `TenantContext`, `CompanyContext`, context middleware, company membership, and scoping concerns.
- ERP operations have service boundaries (`StockLedgerService`, `PurchaseReceivingService`, `OrderWorkflowService`, `WastageReturnService`, finance, journal, note, and report services).
- Dynamic permission catalog, role management, policies, request validation, migrations, and feature tests exist.
- Currency master/configuration and a centralized `CurrencyService` exist; multiple transaction forms persist exchange-rate fields.

### Material risks / gaps found in source

1. **Stock ownership remains warehouse-centric.** `ErpLedgerService` keys snapshots and ledger adjustments on `warehouse_id`; purchases, orders, wastage and returns still pass warehouse context. Warehouse CRUD and transfer routes remain enabled. `site_id` is also stored in some movements, but does not replace the warehouse stock key.
2. **Stock transfer behavior is too simple for the target workflow.** SaaS `WarehouseTransferController` posts both sides through a direct ledger helper. The current schema extends warehouse transfers with optional site IDs/status but lacks a verified site transfer approval/dispatch/receipt workflow, per-line movement idempotency, and audit actors for each stage.
3. **Company boundaries need controller-level review.** Several request rules visible in the ERP controllers scope referenced IDs by `tenant_id` only (e.g. sites, warehouses, products). Company context may constrain some model queries, but tenant-only existence validation can accept a sibling company's ID unless additional checks reject it.
4. **Currency defaults may mask missing snapshots.** Currency setup has legitimate base/default rate `1`; transaction controllers/services have fallback expressions to 1 when a rate lookup is empty. This needs a strict enabled-currency/base-currency validation audit before financial guarantees can be made.
5. **Financial records have mixed representations.** `amount`, `total_amount`, `currency`, and `exchange_rate` appear, but there is no uniform confirmed field contract proving every transaction keeps original amount, rate, base currency code and base amount. Reports must not aggregate raw mixed-currency values.
6. **Business service logic is not consistently authoritative.** Some workflows use ERP services while controllers still validate, calculate rates/budgets, and orchestrate transaction writes. Service ownership and transaction boundaries need per-module verification.
7. **Reporting parity is incomplete.** `ErpReportService` covers a subset of report methods; the reference has more report screens, exports, accounting reports and APIs. Existing SaaS report views/routes do not yet evidence complete parity or consistent filters/exports.
8. **Authorization has improved but needs route-by-route proof.** `CheckPermission` and dynamic permissions exist and routes use them in many areas, but the permission catalog still contains a warehouse module. Verify every company route, nested resource binding, export and site access path. Sidebar visibility alone is not a security boundary.
9. **Frontend standards are not yet met project-wide.** 337 Blade files require a systematic scan for inline styles/scripts, repeated patterns, and calculations. The existing `FRONTEND_STANDARDS.md` describes intended standards, not proof of compliance.
10. **Migration safety.** Warehouse, warehouse transfer, inventory stock and movement schemas are deployed-style migrations. Replacing them must use additive migrations and preserve historic links/data.

## Source areas audited / still requiring deep verification

| Area | Evidence reviewed | Remaining verification |
|---|---|---|
| Models/schema | Model inventories, migration inventory and core stock/currency migrations | Per-field fillable/cast/FK/index audit for every table; compare DB runtime schema |
| Controllers/requests | Company controller inventory and stock/finance request paths | Review every controller action and request rule; policy/model binding cross-company tests |
| Services | Inventory, purchase/order/wastage, currency, finance and report service paths | Full branch/idempotency/rollback review for all services and old source equivalents |
| Routes/auth | Web/API route groups and permission middleware patterns | Generate route-permission matrix and verify all exports/API endpoints |
| Views/assets | Blade/JS/CSS file counts and key warehouse/report pages | Automated static inventory for inline CSS/JS, hardcoded currency and duplicate behavior |
| Jobs/schedules/events | Target jobs and reference module inventory | Compare every command/job/listener/scheduler and failure/retry semantics |
| Runtime data | No production database mutation performed | Inspect schema/data distributions only in an explicitly safe environment |
| Automated behavior | Existing feature test inventory | Map tests to acceptance criteria and add missing focused cases during implementation |

## Phase 0 conclusion

Do not begin destructive schema or broad workflow rewrites from this snapshot alone. First reconcile the field-level map and exact legacy stock transfer lifecycle, then implement in additive phases. No source code, migration, or production data was changed in this audit step.

See also: [module comparison](ERP_MODULE_COMPARISON.md), [database relationships](ERP_DATABASE_RELATIONSHIPS.md), [workflows](ERP_BUSINESS_WORKFLOWS.md), [report inventory](ERP_REPORT_INVENTORY.md), [currency architecture](ERP_CURRENCY_ARCHITECTURE.md), [refactoring plan](ERP_SAAS_REFACTORING_PLAN.md).
