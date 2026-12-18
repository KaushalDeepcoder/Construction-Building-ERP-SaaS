# Invoice Module Audit — Existing ERP vs New Construction ERP SaaS

**Date:** 2026-12-18  
**Phase:** PHASE 1 – Audit Only (No implementation started)  
**Source of Truth (Read-Only):** `/var/www/html/Construction-Building-ERP`  
**Target Codebase:** `/var/www/html/Construction-Building-ERP-SaaS`

---

## 1. Existing ERP Invoice Workflow (`/var/www/html/Construction-Building-ERP`)

### 1.1 Models & Statuses
- **`SalesInvoiceStatusEnum`**: Two statuses — `draft` (`Draft`) and `confirmed` (`Confirmed`).
- **`SalesInvoice`**:
  - Links to `Order` (`site_order_id`), `CustomerPurchaseOrder` (`customer_purchase_order_id`), `Quotation` (`quotation_id`), and `Customer` (`customer_id`).
  - Stores `invoice_amount` (nullable decimal) alongside `subtotal`, `total_discount`, `total_vat`, `grand_total`, `confirmed_at`, `created_by`.
  - `billedAmount()`: Returns `invoice_amount` when set (partial invoice), otherwise `grand_total`.
  - `isPartial()`: Returns `$this->invoice_amount !== null`.
  - `revenueNet()`: Computes proportional net revenue (`billedAmount() * (net / grand_total)`) for partial invoices.
- **`SalesInvoiceItem`**: Stores `sales_invoice_id`, `product_id`, `sort_order`, `description`, `quantity`, `unit_price`, `discount`, `vat_percent`, `line_subtotal`, `vat_amount`, `line_total`.

### 1.2 Automatic Order Invoice (`OrderInvoiceService::syncForOrder`)
- Triggered in `OrderForm` after creating or updating a Site Order.
- **Eligibility Rules**:
  - Skips if `$order->is_lpo` is true.
  - Skips if `$order->customer_id` is null.
  - Skips if `round((float) $order->grand_total, 2) <= 0.009`.
  - Skips if `$order->status` is `Cancelled` or `Rejected`.
- **Sync Behavior (Inside `DB::transaction` with `lockForUpdate`)**:
  - Looks up the first `SalesInvoice` for `site_order_id = $order->id` ordered by `id`.
  - Builds payload: `customer_id`, `site_order_id`, `invoice_date`, `invoice_amount = grand_total`, `subtotal`, `total_discount = 0`, `total_vat`, `grand_total`, `notes = "Invoice for ORD{$order->id}"`.
  - If an invoice exists (Draft or Confirmed), updates it and replaces its line items from `$order->products` (`replaceLine`).
  - If none exists, creates a **Confirmed** invoice (`status = 'confirmed'`, `confirmed_at = now()`) with number `INV-ORD{order_id}`.
  - Note: Does not post an operational journal for site-order invoices in the existing ERP because Builder AR settles via `order_id` payments.

### 1.3 Manual / Partial Invoices (`SalesInvoiceForm` & `OrderInvoiceService`)
- Allows selecting a billable Site Order (non-LPO, has `customer_id`, `grand_total > 0`, not `Cancelled`/`Rejected`, and `remaining > 0.009`).
- **Summary Calculation**:
  - `already_invoiced = sum(billedAmount())` across all `SalesInvoice` rows for `site_order_id` (excluding `$exceptInvoiceId` on edit).
  - `remaining = max(0, round(order.grand_total - already_invoiced, 2))`.
- **Numbering**: `nextInvoiceNumber(Order $order)` counts existing invoices for that `site_order_id`: `0` -> `INV-ORD{id}`, otherwise `INV-ORD{id}-{count + 1}` (e.g., `INV-ORD125-2`, `INV-ORD125-3`).
- **Lifecycle**:
  - `createPartialInvoice()` creates the invoice in **`draft`** status and validates `0 < amount <= remaining` under `lockForUpdate()`.
  - `updatePartialInvoice()` only allows **`draft`** invoices to be edited and revalidates `0 < amount <= remaining` (excluding current invoice).
  - `confirm()` locks the invoice, skips if already `confirmed`, and sets `status = 'confirmed'`, `confirmed_at = now()`.
  - `deleteDraft()` locks the invoice, rejects if not `draft`, deletes items and the invoice.

### 1.4 PDF Generation (`SalesInvoicePdfController` & `CommercialDocumentPdfService::renderSalesInvoice`)
- Checks module permission (`invoices.view` or `quotations.view`).
- Loads company settings (logo, name, address, contact, VAT/TIN, bank details), customer details, site/order reference, and received payment amount.
- Renders A4 PDF (`inline` or `streamDownload`) with line items, subtotal, discount, VAT, grand total, and notes.

### 1.5 Payments, Statements, Credit/Debit Notes & Reports
- **`FinancePaymentService`**: Supports `CustomerReceipt` linked to `order_id` or `sales_invoice_id` (plus `quotation_id`). Validates customer ownership, non-LPO, non-cancelled/rejected status, and outstanding balance via `InvoiceSettlement`.
- **`AccountsLedgerService`**:
  - In Customer Statements / AR, Existing ERP avoided double-counting by querying `SalesInvoice` where `whereNull('site_order_id')` (CPO invoices) and querying `Order`s directly for site orders.
  - Settlements come from `InvoiceSettlement` (`KIND_RECEIPT`, `credit_debit_note_id IS NULL`), and completed `CreditDebitNote`s (`sales_invoice_id` / `quotation_id`) adjust the balance.
- **`CreditDebitNoteService`**: Allows linking Credit/Debit notes to `Confirmed` `sales_invoice_id` of the same customer.

---

## 2. Current SaaS Invoice Workflow (`/var/www/html/Construction-Building-ERP-SaaS`)

### 2.1 Current Implementation
- **`SalesInvoiceController`** (`app/Http/Controllers/Company/SalesInvoiceController.php`):
  - Manual item-based CRUD (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `confirm`).
  - `store()` generates random `INV-` + 8-char string (`INV-XXXXXXXX`), always sets `status = 'draft'`, and does **not** enforce order remaining balance or LPO/cancelled/rejected checks.
  - `update()` and `destroy()` block `confirmed` invoices, but `confirm()` does **not** use `DB::transaction` or `lockForUpdate()`, and does **not** revalidate order remaining balance.
  - **No `OrderInvoiceService`** exists in SaaS; `OrderController::store()` and `update()` do **not** auto-generate or sync invoices.
  - **No PDF route/controller** exists for `SalesInvoice` in SaaS.
- **Customer Payments**:
  - `ErpPaymentController` + `ErpLedgerService` handle `ErpPayment` (`customer-payments`), which only accepts `customer_id`, `bank_account_id`, `amount`, `payment_date`, `payment_method`, `notes` — **no `sales_invoice_id` field**.
  - `App\Services\Erp\FinancePaymentService` already exists with `sales_invoice_id` support in `resolveSettlementSource()` and `assertWithinOutstanding()`, but is not wired into the Customer Payment UI (`ErpPaymentController` / `payments/create.blade.php`).
- **Statements & Reports**:
  - `StatementController::customers()` queries **all** `SalesInvoice`s (including `draft`!) and `ErpPayment`s, without filtering `status = 'confirmed'` and without including `CreditDebitNote`s.
  - `ErpReportService::customerWiseReport()` sums `SalesInvoice` (`status = 'confirmed'`) and `FinancePayment` (`STATUS_CONFIRMED`).
- **PDF Library**:
  - `composer.json` does **not** have `barryvdh/laravel-dompdf` installed; existing SaaS reports (`inventoryExport`) use print-friendly Blade views (`inventory-print.blade.php`).

---

## 3. Database Differences

| Table / Column | Existing ERP | Current SaaS ERP | Gap / Required Change |
|---|---|---|---|
| `sales_invoices.tenant_id` | Not present (single-tenant) | Present (`constrained`) | Preserve in SaaS |
| `sales_invoices.company_id` | Present | Present | Preserve in SaaS |
| `sales_invoices.site_order_id` | Present | Present | Preserve in SaaS |
| `sales_invoices.invoice_amount` | `decimal(15,2) nullable` | **Missing** | **Add `invoice_amount` (`nullable`)** to `sales_invoices` |
| `sales_invoices.currency` / `exchange_rate` | Via company/order | **Missing** on `sales_invoices` | Check if needed or inherit from Order/Company |
| `sales_invoices.deleted_at` | Not used | Not present | Keep hard-delete for Drafts only, and track max suffix so deleted numbers are never reused (or add `deleted_at` + never reuse) |
| `sales_invoice_items.sort_order` | Present (`integer`) | **Missing** | **Add `sort_order`** (or order by `id`) |
| `sales_invoice_items.unit` | Not on item | Present (`string(50) nullable`) | Keep `unit` in SaaS |
| `sales_invoice_items.line_subtotal` | Present | Missing (`line_total` exists) | Optional / computable, or add `line_subtotal` |
| `erp_payments.sales_invoice_id` | Uses `finance_payments` | `erp_payments` has no `sales_invoice_id`; `finance_payments` has `sales_invoice_id` | Align Customer Payments with `FinancePayment` or add `sales_invoice_id` + `InvoiceSettlement` |

---

## 4. Missing Features in SaaS ERP

1. **`OrderInvoiceService`** (`syncForOrder`, `createPartialInvoice`, `updatePartialInvoice`, `confirm`, `deleteDraft`, `invoiceSummary`, `remaining`, `nextInvoiceNumber`).
2. **Automatic Order → Invoice Sync** on `OrderController::store()`, `update()`, and safe handling on order cancel/reject/delete (including `PurchaseToOrderService` auto-created orders).
3. **Partial / Amount-Only Order Invoicing** (`INV-ORD{id}-2`, `INV-ORD{id}-3`, ...) with `Already Invoiced` and `Remaining Amount` live calculation and concurrency locking (`lockForUpdate`).
4. **Strict Number Uniqueness**: Never reuse a deleted draft invoice suffix (`INV-ORD{id}-N`).
5. **Partial Invoice Overwrite Protection**: `syncForOrder` must not overwrite or delete manual partial invoices, and must not cause combined invoiced amount to exceed `order.grand_total`.
6. **Transactional Confirmation** with remaining-balance revalidation and concurrency protection.
7. **A4 Invoice PDF / Print View** (`Confirmed` only) with company logo, details, VAT/TIN, bank details, items, totals, and currency formatting.
8. **Customer Payment ↔ `sales_invoice_id` Integration** (Confirmed invoices only, customer/tenant/company isolation, `InvoiceSettlement`, no duplicate customer balance updates).
9. **Customer Statements & Reports Integration** (Confirmed invoices only, payments, Credit/Debit notes, running/closing balance, no double-counting).
10. **External JS/CSS via Vite** (existing `invoices/_form.blade.php` / new UI must not contain inline `<script>` or `<style>`).
11. **Comprehensive Automated Feature & Concurrency Tests** (20 test scenarios).

---

## 5. Required Changes (Phase-by-Phase Plan)

- **Phase 2 (Auto-Generated Order Invoice)**:
  - Migration: add `invoice_amount` (nullable decimal 15,2) to `sales_invoices`, `sort_order` to `sales_invoice_items`.
  - Model updates on `SalesInvoice` (`billedAmount()`, `isPartial()`, `revenueNet()`, `payments()`).
  - Create `App\Services\Erp\OrderInvoiceService` with `syncForOrder()`.
  - Hook `OrderInvoiceService::syncForOrder()` into `OrderController::store()`, `OrderController::update()`, and `PurchaseToOrderService::syncForPurchase()`.
  - Safeguard: if an order already has manual partial invoices, `syncForOrder` only creates/updates the primary auto-invoice (`INV-ORD{id}`) if present, and caps/protects so combined invoiced amount never exceeds `order.grand_total` (never overwriting or deleting manual partial invoices).
- **Phase 3 (Manual / Partial Invoice)**:
  - Implement `createPartialInvoice()`, `updatePartialInvoice()`, `invoiceSummary()`, and `nextInvoiceNumber()` (using max existing suffix + 1 / `DocumentNumberSequence` or persisted counter so deleted numbers are never reused).
  - Support amount-only partial invoices cleanly in `SalesInvoiceController` without misleading product quantities/prices.
- **Phase 4 (Invoice Status Workflow)**:
  - `SalesInvoiceStatus` enum (`draft`, `confirmed`), transactional `confirm()` with `lockForUpdate()` and remaining-balance revalidation, `deleteDraft()`, and controller/policy enforcement blocking edit/delete on `confirmed`.
- **Phase 5 (Invoice PDF)**:
  - Create `SalesInvoicePdfController` + A4 Blade template (check if `dompdf` is available or render A4 print-ready PDF response; restrict official PDF download to `confirmed` invoices).
- **Phase 6 (Customer Payment Integration)**:
  - Integrate `sales_invoice_id` selection (Confirmed invoices of the selected customer/company/tenant) into Customer Payment flow (`FinancePaymentService` / `ErpPaymentController`) without double-updating customer balances or changing stock.
- **Phase 7 (Customer Statements & Reports)**:
  - Update `StatementController::customers()` and `ErpReportService` (`customerWiseReport`, `customerOutstandingReport`, `customerPaymentReport`, Credit/Debit Note statements) to include Confirmed invoices, linked payments, and Credit/Debit notes without Drafts or double counting.
- **Phase 8 (Invoice UI/UX)**:
  - Upgrade `company/invoices/index`, `create`, `edit`, `show` using reusable Blade components and external Vite JS/CSS (no inline `<script>`/`<style>`).
- **Phase 9 (Tenant Security & Authorization)**:
  - Enforce `tenant_id`, `company_id`, site access, and `invoices.*` permissions on all endpoints and PDF/payment/statement queries.
- **Phase 10 (Automated Testing)**:
  - Write and run all 20 automated tests covering auto-sync, partial invoicing, concurrency, status locks, payments, statements, credit/debit notes, PDF, and tenant/company isolation.

---

## 6. Integration Dependencies

1. **`OrderController` & `PurchaseToOrderService`**: Must invoke `OrderInvoiceService::syncForOrder($order)` whenever an eligible order is created or updated.
2. **`FinancePaymentService` & `ErpPaymentController` / `ErpLedgerService`**: Currently SaaS has both `ErpPayment` (used by `ErpPaymentController` & `StatementController`) and `FinancePayment` (used by `FinancePaymentService` & `ErpReportService`). Phase 6 & 7 must unify/bridge these cleanly so payments against `sales_invoice_id` reflect in both Customer Balance and Statements/Reports without double counting.
3. **`CreditDebitNoteService`**: Uses `sales_invoice_id`; must appear in Customer Statements and reduce/increase invoice outstanding cleanly.
4. **PDF Generation**: `barryvdh/laravel-dompdf` is not currently in `composer.json` (and sandbox has no network access to run `composer require`). Unless `dompdf` is installed out-of-band, Phase 5 can either use an A4 print-ready PDF view or a local/installed PDF generator — to be confirmed before Phase 5.

---

## 7. Open Design Decisions for Approval

Before starting Phase 2, please confirm:
1. **Partial Invoice + `syncForOrder` Rule**: If an order already has manual partial invoices (e.g. `INV-ORD125-2` for 40% of the order) and the order is edited, `syncForOrder` will **never** overwrite or delete the manual partial invoice, and will only update an existing `INV-ORD{id}` auto-invoice up to the remaining un-invoiced balance (or skip creating `INV-ORD{id}` if partial invoices already exist) so total invoiced never exceeds `order.grand_total`.
2. **PDF Rendering (Phase 5)**: Since `barryvdh/laravel-dompdf` is not installed in `composer.json`, should we render an A4 print/PDF Blade view (like `inventory-print.blade.php`) or will `dompdf` be installed?
