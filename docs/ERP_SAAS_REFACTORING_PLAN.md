# ERP SaaS Refactoring Plan

This is a controlled implementation plan based on the audit snapshot. No broad refactor should begin until the field and workflow verification gates below are signed off in code review.

## Phase 0 — Audit and evidence (current)

- [x] Record target and legacy project inventory and major architecture findings.
- [x] Compare module coverage and identify site/warehouse, currency, report, and RBAC risks.
- [x] Preserve uncertainty where behavior is not yet traced to a legacy transition handler.
- [ ] Generate field-by-field model/migration/controller map for every module.
- [ ] Generate exact route-to-permission and model-scope map.
- [ ] Verify legacy workflow states, financial rate direction, and report calculations against handlers and tests.

## Implementation progress (2026-12-16)

- Site stock foundation and transfer workflow implemented additively: site balance table, multi-line transfers, approvals, dispatch/receipt ledger events, idempotency and no-negative-stock checks.
- Purchase receipt, order stock deduction/restoration, wastage and return postings now use site stock when the transaction has a site; warehouse-only records still use legacy stock.
- Added current site stock report and workflow tests. They are not database-executed in this environment because MySQL is unavailable and PDO SQLite is not installed. Build and static checks are recorded in the delivery notes.
- Remaining phases below are open; this progress does not establish full ERP acceptance or currency/report/RBAC parity.

## Phase 1 — Tenant/company safety

Prove membership-derived context and scope all queries, relationship validation, nested model bindings and exports by company. Fix global role assignment or tenant-only validation issues via additive migrations and service changes. Acceptance: cross-tenant/company access tests for every business resource family.

## Phase 2 — Site-owned stock model

Define canonical stock key (`tenant_id`, `company_id`, `site_id`, `product_id`, unit/location dimensions if justified). Additive schema and reconciliation tooling; retain warehouse identifiers and historical rows. Build transaction-locked, idempotent ledger service. Migrate only records with deterministic site mapping; report unmapped balances for operator review.

## Phase 3 — Site stock transfer

Trace legacy site transfer lifecycle. Implement company-scoped endpoints, authorization, state transitions, per-line audit fields, row locks, and paired movement references. Only implement partial receipt if reference workflow confirms it. Do not expose warehouse CRUD from normal ERP navigation once site workflows cover required use cases; retain legacy compatibility routes/data until dependencies are retired.

## Phase 4 — Operations integration

Route purchase receiving, order approval/deduction, wastage, return and purchase-to-order through the canonical site ledger. Preserve original status transitions and duplicate-posting protections. Reconcile legacy warehouse stock references and user assignments safely.

## Phase 5 — Currency/finance

Adopt explicit snapshot contract from [currency architecture](ERP_CURRENCY_ARCHITECTURE.md). Refactor purchases, orders/invoices, expenses, customer/supplier payments, cash/bank, budgets and notes. Convert reports to grouped originals plus base consolidated totals. Ensure journal and party ledger postings share the persisted snapshot.

## Phase 6 — Reporting and exports

Use [report inventory](ERP_REPORT_INVENTORY.md) to assign parity status and report owner. Centralize query/filter and calculation layers. Match screens and exports, enforce permissions/sites, and test calculations against fixtures.

## Phase 7 — RBAC, navigation and frontend

Derive sidebar module/action entries from subscription + database permissions; enforce same authorization on backend. Review all Blade views for inline CSS/JS and business calculations, then extract only repeated patterns into shared components/modules. Avoid speculative folder creation.

## Phase 8 — Regression and release gate

Run existing suite plus requested focused acceptance tests, migrations on disposable clean and upgrade databases, Vite build, route checks, and report/export parity. Capture results and unresolved data mapping before rollout. Never run destructive migrations on production; use additive backfills, dry-run reconciliation and reversible rollout controls.

## Per-phase change log requirement

For each implementation slice record files added/changed, migration and rollback behavior, workflow change, relevant test/build commands and outcomes, and remaining risks. Avoid claiming completion based on generated documentation or file presence alone.
