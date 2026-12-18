# ERP Database Relationships — SaaS Review

This document describes the intended tenancy boundary and observed core target relationships. It is not a substitute for generated per-column FK/index verification. The legacy model map is in [ERP_RELATIONSHIPS.md](ERP_RELATIONSHIPS.md).

## Required ownership graph

```mermaid
erDiagram
    TENANT ||--o{ COMPANY : owns
    TENANT ||--o{ TENANT_USER : membership
    USER ||--o{ TENANT_USER : joins
    COMPANY ||--o{ COMPANY_USER : membership
    USER ||--o{ COMPANY_USER : joins
    COMPANY ||--o{ SITE : operates
    COMPANY ||--o{ CUSTOMER : serves
    COMPANY ||--o{ SUPPLIER : buys_from
    COMPANY ||--o{ PRODUCT : catalogs
    COMPANY ||--o{ PURCHASE : records
    COMPANY ||--o{ ORDER : records
    SITE ||--o{ PURCHASE : receives_for
    SITE ||--o{ ORDER : fulfills
    SUPPLIER ||--o{ PURCHASE : supplies
    CUSTOMER ||--o{ ORDER : places
    PURCHASE ||--|{ PURCHASE_ITEM : contains
    ORDER ||--|{ ORDER_ITEM : contains
    SITE ||--o{ INVENTORY_STOCK : holds
    PRODUCT ||--o{ INVENTORY_STOCK : counted_as
    INVENTORY_STOCK ||--o{ STOCK_MOVEMENT : reconciles
    COMPANY ||--o{ CURRENCY_CONFIGURATION : enables
    CURRENCY ||--o{ CURRENCY_CONFIGURATION : configured
    COMPANY ||--o{ EXPENSE : incurs
    SITE ||--o{ EXPENSE : attributes
    COMPANY ||--o{ FINANCE_PAYMENT : records
    COMPANY ||--o{ JOURNAL_ENTRY : posts
    JOURNAL_ENTRY ||--|{ JOURNAL_LINE : contains
```

## Scope rules

- Tenant owns operating companies, tenant membership, domain and subscription state.
- Company owns ERP records. Every business record should have immutable `tenant_id` and `company_id`, including child rows where useful for direct query isolation.
- Site belongs to exactly one company. Site assignments must be membership constrained and checked on every route/action.
- Company-level catalogs may be shared within that company; no global `company_id IS NULL` exception may cross tenant boundaries.
- Every foreign reference supplied by a user must be checked against the resolved company, not merely the tenant.
- Company context must be derived from authenticated company membership. Frontend tenant/company IDs are selectors only and must be re-authorized.

## Observed inventory location discrepancy

Target `InventoryStock` and `StockMovement` currently include warehouse-oriented keys. `ErpLedgerService` updates snapshots using `(tenant_id, warehouse_id, product_id)` and transaction paths pass warehouse IDs. Site IDs appear as metadata/secondary context in some stock movements. Therefore site stock cannot yet be treated as an authoritative, independently reconcilable balance. A migration must not drop warehouse keys: preserve historical movements and map them to a site only when a verified relation or deterministic migration rule exists.

## High-priority relationship checks

1. Unique keys should include `tenant_id, company_id` for company-local codes/document numbers, plus relevant soft-delete semantics.
2. Add/verify indexes for `(tenant_id, company_id, site_id, date/status)`, stock identity and reference/idempotency keys.
3. Child rows such as journal lines, payment items, invoice items, note items, transfer items and stock movements should carry tenant/company identity or be queried only through safely scoped parents with enforced foreign keys.
4. Currency records must reference a company-enabled currency and retain transaction snapshots.
5. Stock movements need unique reference identity sufficient to prevent duplicate confirmation postings; stock snapshot and ledger update must share a transaction and row lock.
6. Transfers require same-company source/destination site FKs and line-level product references.

## Validation still required

Generate a migration-by-migration table/column/FK/index report and compare it with Eloquent relationships, fillable/casts, and the actual database schema. Specifically inspect `journal_lines`, finance/payment child records, bank statement lines, inventory snapshots/movements, warehouse transfer items, and soft deletion behavior. Do not rewrite deployed migrations or drop legacy columns as part of that work.
