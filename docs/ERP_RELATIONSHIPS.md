# Construction-Building-ERP — Entity Relationships & Schema Architecture

Source inspected: `/var/www/html/Construction-Building-ERP` (read-only).

---

## 1. Core & Master Data Relationships

```mermaid
erDiagram
    Company ||--o{ Moderator : "company_id"
    Company ||--o{ Store : "company_id"
    Company ||--o{ Site : "company_id"
    Company ||--o{ Customer : "company_id"
    Company ||--o{ Supplier : "company_id"
    Company ||--o{ Currency : "company_id"
    Company ||--o{ Tax : "company_id"

    Moderator }o--o{ Site : "site_moderator"
    Moderator ||--o{ ModeratorFcmToken : "moderator_id"
    Role ||--o{ Moderator : "role_id / slug"
    Role }o--o{ Permission : "role_permission"
    Module ||--o{ Module : "parent_id"

    Customer ||--o{ Site : "customer_id"
    Store ||--o{ Site : "nearby_store (code)"
    Moderator ||--o| Store : "manager_id"

    Category ||--o{ Product : "category_id"
    Unit ||--o{ Product : "unit_type"
    Product ||--o{ ProductImage : "product_id"
    Product }o--o{ Product : "product_materials (BOM)"
    Product ||--o{ Stock : "product_id"
```

---

## 2. Inventory, Purchases, Orders, Wastage & Returns

```mermaid
erDiagram
    Supplier ||--o{ ProductPurchase : "supplier_id"
    Site ||--o{ ProductPurchase : "site_id"
    ProductPurchase ||--o{ ProductPurchaseItem : "product_purchase_id"
    Product ||--o{ ProductPurchaseItem : "product_id"
    ProductPurchase ||--o| Order : "generated_order_id"

    Site ||--o{ Order : "site_id"
    Customer ||--o{ Order : "customer_id"
    Moderator ||--o{ Order : "site_manager_id / transport_manager_id"
    Order }o--o{ Product : "order_products (pivot)"
    Order ||--o{ OrderCustomProduct : "order_id"
    OrderCustomProduct ||--o{ OrderCustomProductImage : "order_custom_product_id"
    Order ||--o{ Delivery : "order_id"

    Order ||--o{ OrderReturn : "order_id (nullable)"
    Site ||--o{ OrderReturn : "site_id"
    OrderReturn ||--o{ OrderReturnItem : "order_return_id"

    Order ||--o{ Wastage : "order_id (nullable)"
    Site ||--o{ Wastage : "site_id"
    Wastage ||--o{ WastageProduct : "wastage_id"

    Site ||--o{ StockTransfer : "from_site_id / to_site_id"
    StockTransfer }o--o{ Product : "stock_transfer_products"

    Company ||--o{ InterCompanyStockTransfer : "company_id / to_company_id"
    InterCompanyStockTransfer ||--o{ InterCompanyStockTransferItem : "inter_company_stock_transfer_id"
```

### Polymorphic `Stock` Reference (`stocks.reference_type`, `stocks.reference_id`)
- `App\Models\ProductPurchase` (`in` on confirm, `out` on reverse/delete)
- `App\Models\Order` (`out` on approval / LPO / custom `outfordelivery`, `in` on rejection)
- `App\Models\CustomerPurchaseOrder` (`out` on `out_for_delivery`)
- `App\Models\Wastage` (`out` on `approved`)
- `App\Models\OrderReturn` (`in` on `approved`)
- `App\Models\StockTransfer` (`out` + `in` on `approved`)
- `App\Models\CreditDebitNote` (`in` / `out` on `post()`)
- `App\Models\InterCompanyStockTransfer` (`out` in source, `in` in destination)

---

## 3. Commercial Flow: Quotations, Aluminium, CPOs & Sales Invoices

```mermaid
erDiagram
    Customer ||--o{ Quotation : "customer_id"
    Site ||--o{ Quotation : "site_id"
    Quotation ||--o{ Quotation : "parent_quotation_id / root_quotation_id"
    Quotation ||--o{ QuotationItem : "quotation_id"
    Quotation ||--o{ QuotationAudit : "quotation_id"
    Quotation ||--o{ QuotationFollowUp : "quotation_id"
    Quotation ||--o{ QuotationPdf : "quotation_id"

    AluminiumProfileSystem ||--o{ AluminiumProfilePart : "profile_system_id"
    AluminiumProfileSystem ||--o{ QuotationItem : "profile_system_id"

    Quotation ||--o{ CustomerPurchaseOrder : "quotation_id"
    CustomerPurchaseOrder ||--o{ CustomerPurchaseOrderItem : "customer_purchase_order_id"
    CustomerPurchaseOrder ||--o{ SalesInvoice : "customer_purchase_order_id"
    Order ||--o{ SalesInvoice : "site_order_id"
    SalesInvoice ||--o{ SalesInvoiceItem : "sales_invoice_id"
```

---

## 4. Finance, Accounting, GL & Assets

```mermaid
erDiagram
    Customer ||--o{ FinancePayment : "customer_id"
    Supplier ||--o{ FinancePayment : "supplier_id"
    Moderator ||--o{ FinancePayment : "moderator_id"
    ExpenseCategory ||--o{ FinancePayment : "expense_category_id"
    BankAccount ||--o{ FinancePayment : "bank_account_id"
    CashInHand ||--o{ FinancePayment : "cash_in_hand_id"
    FinancePayment ||--o{ FinancePaymentItem : "finance_payment_id"
    FinancePayment ||--o{ FinancePaymentNote : "finance_payment_id"

    Moderator ||--o{ CashInHand : "moderator_id"
    Site ||--o{ CashInHand : "site_id"
    CashInHand ||--o{ CashInHandTransaction : "cash_in_hand_id"

    BankAccount ||--o{ BankStatement : "bank_account_id"
    BankStatement ||--o{ BankStatementLine : "bank_statement_id"

    CreditDebitNote ||--o{ CreditDebitNoteItem : "credit_debit_note_id"
    CreditDebitNote ||--o{ CreditDebitNoteAudit : "credit_debit_note_id"
    CreditDebitNote ||--o{ AccountingEntry : "credit_debit_note_id"
    CreditDebitNote ||--o{ PartyLedgerEntry : "credit_debit_note_id"

    GlAccount ||--o{ JournalLine : "gl_account_id"
    JournalEntry ||--o{ JournalLine : "journal_entry_id"
    OpeningBalanceBatch ||--o{ OpeningBalanceLine : "opening_balance_batch_id"

    BankAccount ||--o{ CompanyAsset : "bank_account_id"
    Supplier ||--o{ CompanyAsset : "supplier_id"
    Site ||--o{ CompanyAsset : "site_id"
    JournalEntry ||--o| CompanyAsset : "funding_journal_entry_id"
```

### Polymorphic `JournalEntry` Sources (`journal_entries.source_type`, `source_id`)
- `App\Models\ProductPurchase` (`product_purchase`)
- `App\Models\SalesInvoice` (`sales_invoice`)
- `App\Models\FinancePayment` (`finance_payment`)
- `App\Models\Stock` (`stock_out` COGS)
- `App\Models\CreditDebitNote` (`credit_debit_note`)
- `App\Models\OpeningBalanceBatch` (`opening_balance`)
- `App\Models\CompanyAsset` (`asset_funding`, `asset_impairment`, `asset_disposal`, `asset_depreciation` via `asset_id * 1_000_000 + YYYYMM`)

### Polymorphic `InvoiceSettlement` Sources (`invoice_settlements.source_type`, `source_id`)
- `sales_invoice` (`SalesInvoice`)
- `order` (`Order`)
- `quotation` (`Quotation`, legacy)
- `product_purchase` (`ProductPurchase`)
- Settled by `FinancePayment` (`KIND_RECEIPT`) or `CreditDebitNote` (`KIND_REFUND`).

---

## 5. Complete Model-to-Table Relationship Index

- **Company-Scoped (`BelongsToCompany` = 59 models):** All operational, master, commercial, and financial models except `Company`, `User`, `Material` (extends `Product`), `Module`, `ModeratorFcmToken`, `FinancePaymentItem`, `FinancePaymentNote`, `JournalLine`, `OpeningBalanceLine`, `QuotationPdf`.
- **Soft-Deleted (6 models/tables):** `Company`, `Customer`, `Order`, `Site`, `Store`, `Supplier`.
- **Shared Tables (`config/company.php['shared_tables']`):** `products`, `product_images`, `product_materials`, `categories`, `units` (all use `company_id = NULL` in existing ERP).
