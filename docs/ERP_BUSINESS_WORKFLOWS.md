# Construction-Building-ERP — Business Workflows & Multi-Company Logic

Source inspected: `/var/www/html/Construction-Building-ERP` (read-only).

---

## 1. Site Creation & Management
- **Classes:** `SiteService`, `SiteForm` (Livewire), `Site` (`BelongsToCompany`, `SoftDeletes`), `StoreContextService`.
- **Workflow:**
  - `SiteForm::save()` validates `name` (`company_unique`), `nearby_store` (`Store::activeCodes()`), `location`, `start_date` (`d/m/Y`), `budget_amount` (`decimal:0,2`), `status` (`0|1`), and `selected_supervisors.*` (active `Moderator`s in `RoleEnum::siteAssignableSlugs()`).
  - Auto-selects `nearby_store` if only 1 active `Store` exists.
  - Syncs `site_moderator` pivot and sets legacy `site_manager_id = $supervisorIds[0] ?? null`.
  - **Island Behavior:** If `Store::isIslandStore($site->nearby_store)` is true, `StoreContextService` routes site users (`SiteSupervisor`, `Engineer`) and orders to the `'island'` stock ledger.

---

## 2. Customer & Supplier Management
- **Customer (`Customer`, `CustomerForm`):** `BelongsToCompany`, `SoftDeletes`. Checks `hasModuleAction('customers', 'create'|'edit')`. Normalizes phone to last 7 digits (Seychelles `+248`). Status stored as boolean (`active|inactive`).
- **Supplier (`Supplier`, `SupplierService`, `SupplierForm`):** `BelongsToCompany`, `SoftDeletes`. `supplier_type` in `General Supplier`, `LPO Supplier`, `Overseas Supplier`. Unique `email` and `phone` per company ignoring `deleted_at`.

---

## 3. Product & Material Management, Unit Conversion & Store Stock
- **Shared Table (`products`):** `Product` and `Material` (extends `Product`) share `products`.
  - `is_product`: `0` = Material, `1` = Material as Product, `2` = Material + Product.
  - `type`: `ProductTypeEnum::Product | Material`.
  - `store` scopes: `both`, `lpo`, `hardware_store`, `workshop_store`, `island_store`.
- **Unit Conversion (`Product`):**
  - `effectiveConversionRate()`: returns `1.0` if `conversion_rate <= 0` or `purchase_unit === unit_type`, else `(float) $this->conversion_rate`.
  - `purchaseQtyToStock(qty)`: `round(qty * effectiveConversionRate(), 4)`.
  - `stockQtyToPurchase(qty)`: `round(qty / rate, 4)`.
- **Store Stock Settings & Ledger (`StockService`):**
  - `store_stock_settings` JSON stores per-store `low_stock_threshold` keyed by store code.
  - `StockService::adjustStock()` runs in `DB::transaction()`, queries latest active (`status = true`) `Stock` row for `(product_id, location, is_product)` (`main` and `hardware_store` share `['main', 'hardware_store']` or `NULL`).
  - Balance math: `'in' => current + qty`, `'out' => current - qty`, `'adjustment' => qty`. Throws `InsufficientStockException` if `'out'` would go `< 0`.
  - Formats signed note via `StockNoteQuantity::formatSignedNote()`. On `'out'`, posts COGS via `OperationalJournalService::forStockOut($stock)`.
- **Imports (`ProductImport`, `MaterialImport`):** Resolve store aliases, auto-create `Category` (and `Unit` in `MaterialImport`), upsert `Product`, post initial `'adjustment'` stock, and match images from `public/product-images` (>=85% Levenshtein similarity).

---

## 4. Purchase & Stock Receiving
- **Classes:** `ProductPurchaseService`, `PurchaseToOrderService`, `HariSupplierPurchaseService`, `ProductPurchaseForm`.
- **Receiving Flow (`ProductPurchaseService`):**
  - Computes `subtotal`, `other_charges`, `vat_percent` (defaults to `Company->vat_percent` or `15.0`), `vat_amount`, `total_amount`, and multi-currency `exchange_rate`.
  - Normalizes each line's `stock_location` via `Store::normalizeTransferEndpoint()`.
  - On confirmed (`status = true`): posts `OperationalJournalService::forProductPurchase()` (`DR Inventory / CR Supplier`), converts qty via `purchaseQtyToStock()`, and calls `StockService::adjustStock(..., 'in', ..., $stock_location)`.
  - **Duplicate Guard:** `purchaseStockAlreadyReceived()` checks `Stock` for `(ProductPurchase::class, id, 'in')`. On update, reverses old `'in'` lines via `'out'` before re-applying. On delete, `PurchaseToOrderService::handlePurchaseDeleting()` blocks deletion if linked order is `delivered` or `outfordelivery`.
- **Auto-Order (`PurchaseToOrderService::syncForPurchase`):**
  - When `site_id` is set and `skip_auto_order` is false, creates/updates an `approved` site `Order` (`generated_purchase_id`), converts currency via `toDefaultAmount()`, sets `deduction_store`, and deducts stock (`'out'`), guarding against duplicates by checking active `Stock` (`out`, `Order::class`, `order_id`, `location`).
- **Inter-Company Enterprise→Builder (`HariSupplierPurchaseService`):**
  - When seller = `Hari Enterprise` and buyer = `Hari Builder` with `buyer_site_id`, `approve()` locks the order (`generated_order_id` guard), deducts Enterprise stock, creates/maps products in Builder via `ReceivingCompanyProduct::findOrCreate()`, creates a Builder `ProductPurchase` (`skip_auto_order = true`) + approved `Order` (`source_enterprise_order_id`), and deducts Builder stock.

---

## 5. Order & LPO Approval, Delivery, & Stock Deduction
- **Status Machine (`OrderStatusEnum`):** `pending` → `approved` → `outfordelivery` → `delivered` (or `rejected` / `cancelled`).
- **Bucketed `product_status` JSON:** Independently tracks `hardware`, `workshop`, `both`, `custom` (treated as `workshop`), and `lpo` (`{supplier_id: status}`). `Order::syncOrderStatusFromProductStatuses()` derives the parent `orders.status`.
- **Stock Deduction Rules:**
  - **Hardware / Workshop / Both:** Deducted on **Approval** (`OrderWorkflowService::deductHardwareStockOnApproval`, `deductWorkshopStockOnApproval`, `OrderForm::deductStockForApprovedOrder`, `StoreOrderController::handleApproval`). Ledger resolved via `StockService::resolveStockLedgerLocation()` (`island` vs `hardware_store`/`workshop_store`). Duplicate guard checks active `Stock` (`out`, `Order::class`, `order_id`, `location`).
  - **Custom Products (`OrderCustomProductManager`):** Measures `(sum of measurements or h1+h2+w1+w2) * actual_pcs`, stores `connected_products` in `product_details` JSON. In Admin `OrderForm`, `custom` bucket deducts on `outfordelivery`.
  - **LPO (`LpoStockDeductionService`):** Applies to `store = 'lpo'` with pivot `deduct_stock = true`. Deducts `'out'` on `'main'` when entering `approved|outfordelivery|delivered`, guarded by exact note `"Order #{$orderId} - LPO Stock Deducted (supplier {$supplierId})"`. Restores `'in'` if moved back to `pending|rejected`.
  - **Rejection Restoration:** `WastageReturnStockService::restoreStockForOrder()` checks `wasStockDeductedForOrderProduct()` before posting `'in'`.
  - **Delivery & Print Notes:** `TransportManagerController::updateDeliveryStatus()` transitions `outfordelivery` → `delivered` when `is_transport` is enabled, recording `driver_name` and `vehicle_number`. `PrintNote` logs standalone dispatch notes.

---

## 6. Quotations, Aluminium, Customer POs & Invoices
- **Quotations (`QuotationService`, `QuotationStatusEnum`):**
  - Forward-only transitions: `draft` → `accepted|converted|rejected`; `accepted` → `converted|rejected`; `converted` & `rejected` are terminal.
  - Revisions: `<seq>-1` per site; editing an `accepted` quotation with item changes creates a new revision (`is_latest` updated).
  - **Math (`QuotationCalculator`):** Normalizes units (`METER`, `METER_SQUARE`, `SQUARE_FEET`, `PIECE`, `PAIR`). Line VAT is `0.0`; document VAT applies to `product_subtotal` (`vat_percent`, default `15%`). Extras (`labour + material_expenses + transport + profit`) are untaxed.
- **Aluminium (`AluminiumCatalogService`, `AluminiumRateService`, `FrameBuilderService`, `AluminiumFrameMaterialService`, `AluminiumFrameTemplateService`):**
  - Manages profile systems/parts, company default rates, binary-split & sliding frame geometry, cut-length/glass area pricing, and system/custom templates.
- **Customer Purchase Orders (`CustomerPurchaseOrderService`):**
  - `convertFromQuotation()`: verifies store stock, creates `CPO-XXXX` (`accepted`), marks quotation `converted`, and auto-creates a **draft** `SalesInvoice` (`INV-CPO-XXXX`).
  - Deducts stock **only on first transition into `out_for_delivery`** (guarded by `Stock` `out` check).
  - `cancel()` deletes draft invoices and reverts parent quotation to `accepted` if all sibling CPOs are cancelled.
- **Sales Invoices (`CustomerPurchaseOrderService::confirm`, `OrderInvoiceService`):**
  - Confirming a CPO invoice posts `OperationalJournalService::forSalesInvoice()` (`DR Customer AR / CR Revenue + VAT Payable`).
  - `OrderInvoiceService` creates full/partial invoices (`INV-ORD{id}`) against site `Order`s without posting duplicate operational journals (AR settles via `order_id` payments).

---

## 7. Finance: Payments, Cash In-Hand, Bank Statements, Credit/Debit Notes, GL & Assets
- **Payments (`FinancePaymentService`):**
  - Kinds: `CustomerReceipt` (`RCPT`), `SupplierPayment` (`SPAY`), `ExpensePayment` (`EPAY`) numbered via `DocumentNumberSequence` (`{PREFIX}/{YYYY}/{0001}`).
  - Methods: `bank|cheque|phone` → `BankAccount`; `cash|cash_in_hand` → `CashInHand` (must match document `site_id` if present).
  - Workflow: `draft` → `confirm()` (locks, runs `assertWithinOutstanding()`, updates `CashInHandService`, creates `InvoiceSettlement`, posts `OperationalJournalService::forFinancePayment()`).
  - **Withholding VAT & Tax:** `withholding_tax_*` applies only to `CustomerReceipt`; `withholding_vat_*` applies to `CustomerReceipt` and `SupplierPayment`. `settledAmount() = amount + withholding_vat_amount + withholding_tax_amount`. WHT is tracked document-wise and settled via `markWithholdingPaid()`.
- **Cash In-Hand (`CashInHandService`):** Tracks employee/site cash balances (`CashInHand` + `CashInHandTransaction`) with overdraft guard (`amount - current <= 0.009`) on `TYPE_OUT`.
- **Bank Statements (`BankStatementService`):** Period reconciliation (`BST/{YYYY}/{0001}`) pulling unclaimed `AccountsLedgerService::bankEvents()` plus manual/service-charge lines. Confirmed service charges feed `bankEvents()` and `profitAndLoss()`.
- **Credit & Debit Notes (`CreditDebitNoteService`, `CreditDebitNoteCalculator`, `CreditDebitNoteBalance`):**
  - Types: `sales_credit` (`SCN`), `sales_debit` (`SDN`), `purchase_credit` (`PCN`), `purchase_debit` (`PDN`).
  - Workflow: `Pending` → `approve()` → `post()` (`Completed`) → `reverse()` (creates new `Pending` reversal note).
  - Posting writes `AccountingEntry`, `PartyLedgerEntry`, optional `InvoiceSettlement::KIND_REFUND`, optional `StockService::adjustStock()` (when `stock_movement_confirmed` & `Good` condition), and `OperationalJournalService::forCreditDebitNote()`.
- **General Ledger & Opening Balances (`GlAccountMapper`, `JournalPostingService`, `OperationalJournalService`, `OpeningBalanceService`, `TrialBalanceService`):**
  - 16 standard GL codes (`1000` Bank .. `5200` Depreciation Expense). `JournalPostingService::postIfNew()` enforces balanced entries (`|DR - CR| <= 0.009`) and prevents duplicate `(source_type, source_id)` postings.
  - `OpeningBalanceService` manages `OpeningBalanceBatch` (`draft` → `locked`) and migrates `bank_accounts.opening_balance` against `capital` (`3000`).
- **Assets & Depreciation (`AssetFundingService`, `DepreciationService`):**
  - Funding methods (`bank|supplier|capital|opening`) post `DR Fixed Asset (1300) / CR Bank|Asset Payable|Capital`. Supports impairment and disposal (`gain 4100` / `expense 5000`).
  - `DepreciationService` calculates monthly straight-line `(purchase_value - residual_value) / useful_life_months`, idempotent per month via `sourceId = assetId * 1_000_000 + YYYYMM`.
- **Profit & Loss & Inventory Valuation (`SiteBudgetProfitLossService`, `InventoryValuationService`):**
  - `SiteBudgetProfitLossService`: `Site Budget - (Confirmed Site Purchases + Direct Store Orders + Confirmed Site Expenses)`.
  - `InventoryValuationService`: Global & chronological dated Weighted Average Cost (WAC) for COGS and inventory valuation.

---

## 8. Stock Transfers, Wastages & Returns
- **Store-to-Store & Site-to-Site (`StockTransferService`):** `pending` → `approved` (moves stock `'out'` + `'in'`, guarded by `transferStockAlreadyApplied()`) → `outfordelivery` → `delivered` (or `rejected`/`cancelled`). Main-to-main (`hardware_store` ↔ `workshop_store`) restricts to `store = 'both'`.
- **Inter-Company (`InterCompanyStockTransferService`):** `pending` → `approved|cancelled`. Deducts from source company, maps/creates product in destination via `ReceivingCompanyProduct`, switches `CompanyContext::runFor()`, adds `'in'` to destination store.
- **Direct Praslin Add (`DirectPraslinStockController`):** Adds `'in'` directly to `'island'` ledger.
- **Wastages & Returns (`WastageService`, `ReturnService`, `WastageReturnStockService`):**
  - `ResolvesWastageReturnSiteContext` infers `type`, `site_id`, `store_id`, and `stock_location`.
  - `WastageService` enforces `totalWastageQty <= max(0, orderedQty - returnedQty)` on order-linked wastages.
  - `WastageReturnStockService` manages stock **only when `status === 'approved'`** (`WastageStatusEnum::shouldManageStock()`), clearing prior `Stock` rows for the record before re-posting `'out'` (wastage) or `'in'` (return), plus cascading BOM `product_materials` on `'main'` ledger for order-linked products.

---

## 9. Multi-Company Logic & SaaS Tenant Isolation Conflicts

### How Existing Multi-Company Works
- `CompanyContext` + `CurrentCompany` (cookie `hb_current_company_id` → session `current_company_id` → `$user->company_id` → `defaultId()`).
- `SetCompanyContext` middleware binds `CompanyContext` on every web and API request.
- `CompanyAwareBuilder` (custom DB query builder) + `BelongsToCompany` trait call `CompanyQuery::apply()` on `config('company.tables')` and `CompanyForeignKeyGuard::assertRow()` on saves.
- `Moderator`: `allow_both_companies` controls header dropdown & company switching (`canSwitchCompanies()`). `role` (`super_admin`, `admin`, etc.) + company-scoped `roles`/`permissions` + `site_moderator` + `stores.manager_id` control granular access.

### Critical SaaS Tenant Isolation Conflicts
1. **Hardcoded Two-Company Logic (`Hari Builder` & `Hari Enterprise`):** `CompanyModules::kind()` classifies companies into `builder`, `enterprise`, or `unknown` by name/slug. Any new SaaS tenant gets `KIND_UNKNOWN` and is locked out of `orders`, `lpo`, `quotations`, `credit_notes`, `debit_notes`, and all `AccountsMenu` modules. `HariSupplierPurchaseService` assumes cross-company Enterprise→Builder flows.
2. **11 `BelongsToCompany` Models Missing from `config/company.php['tables']`:** `gl_accounts`, `journal_entries`, `opening_balance_batches`, `sales_invoices`, `sales_invoice_items`, `customer_purchase_orders`, `customer_purchase_order_items`, `expense_categories`, `aluminium_frame_templates`, `quotation_audits`, and `quotation_follow_ups` are **completely unscoped on reads**, leaking data across companies/tenants!
3. **`GlAccountMapper::$cache` Not Keyed by `company_id`:** Cross-company operations (`CompanyContext::runFor()`) can write Tenant A's `gl_account_id` into Tenant B's `journal_lines`.
4. **Globally Shared Tables (`shared_tables`):** `products`, `product_images`, `product_materials`, `categories`, `units` force `company_id = NULL`, exposing one tenant's catalog to all other tenants.
5. **Unbounded `allow_both_companies`:** Grants visibility across *every* company on the platform rather than only companies within a specific `tenant_id`.
6. **Silent `defaultId()` Fallback:** Unbound `CompanyContext` (jobs, console, webhooks) silently falls back to the default company instead of failing closed.
7. **Unscoped Child Line Tables:** `journal_lines`, `opening_balance_lines`, `bank_statement_lines`, `finance_payment_items`, `finance_payment_notes` lack `company_id`; combined with `journal_entries` missing from `config/company.php`, `TrialBalanceService::asOf()` aggregates all companies together.

---

## SaaS implementation gap review (2026-12-16)

The legacy workflows above remain the reference evidence. In the SaaS, purchase, order, wastage, and return services exist, but stock posting still uses warehouse identity as a primary key. The simple warehouse transfer path adjusts both warehouses directly. It does not yet establish the staged site transfer workflow described in the SaaS request. Keep the detailed legacy lifecycle above intact and verify each transition from source handlers before porting. See [full audit](FULL_ERP_AUDIT.md) and [SaaS comparison](ERP_MODULE_COMPARISON.md).

## SaaS site stock implementation (2026-12-16)

- Added separate `site_stock_balances` and site transfer/item tables. Existing warehouse balances, transfer records and foreign keys remain unchanged for historical continuity.
- Site transfer states are `pending_approval → approved → in_transit → received`; pending transfers may be rejected. Dispatch deducts the source site, receipt credits the destination, and both stages create immutable site-linked stock movements in the same transaction as the state change.
- Each transfer item is one product/location/quantity line. Partial receipt is not implemented because legacy site transfer behavior has not yet been fully verified.
- Purchase receiving, order approval/rejection, wastage and returns use the site ledger when the owning transaction has `site_id`; warehouse-only transactions retain the legacy ledger path.
- Site stock rows are company/site/product/location keyed, updates lock the balance row, negative balances are rejected, and stock movements use a unique idempotency key.
- The current screen supports multi-item transfer creation, approval actions and current site balance visibility. A site stock report is available under ERP Reports.
- Database-backed execution remains to be verified where a MySQL test database is available. This workspace has no reachable MySQL service and its PHP runtime has no SQLite PDO driver; PHP lint, Laravel route discovery, Blade compilation and Vite build succeeded.
