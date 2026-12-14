# Construction-Building-ERP → SaaS Migration Plan

Target SaaS Project: `/var/www/html/Construction-Building-ERP-SaaS`
Source ERP Project: `/var/www/html/Construction-Building-ERP`

---

## 1. Architectural Shift: Single-DB 2-Company → Multi-Tenant Multi-Company SaaS

In the existing ERP, `companies` was retrofitted onto a single-company schema (with `Hari Builder` & `Hari Enterprise` hardcoded, `shared_tables` using `company_id = NULL`, and `moderators.allow_both_companies` granting global cross-company access).
In the current SaaS scaffold, `tenants` currently acts as a single company (`tenant_user`, `domain_tenant`).

**Target Phase A Architecture:**
- **`tenants`**: SaaS workspace / subscription boundary (`tenant_id` on all tenant-scoped and ERP tables).
- **`companies`**: Business entities belonging to a `tenant_id` (1 Tenant → N Companies).
- **`company_user`** (replaces `moderators.company_id` + `allow_both_companies`): Many-to-many user membership per company (`tenant_id`, `company_id`, `user_id`, `role_id`, `status`, `is_default`).
- **`domains` & `company_domain` / `domain_tenant`**: Shared & custom domains mapped to tenants and companies (many-to-many).
- **Context Middleware:** Resolves `TenantContext` (from domain/user/session) and `CompanyContext` (from user's `company_user` memberships, never trusting global `defaultId()` fallback).

---

## 2. Table & Model Migration Mapping

### A. Core, Auth, RBAC & Multi-Company
| Existing ERP Table / Model | Action | Target SaaS Table / Model | Scope & Redesign Notes |
|---|---|---|---|
| `companies` / `Company` | **Modify / Redesign** | `companies` / `Company` | Add `tenant_id` (FK→`tenants`), remove hardcoded `Hari Builder`/`Hari Enterprise` logic & `CompanyModules::kind()`. |
| `moderators` / `Moderator` | **Redesign / Merge** | `users` / `User` + `company_user` | Merge `moderators` into `users` (`tenant_id`, `phone`, `avatar_path`, `status`, `fcm_token`); move `company_id` + `allow_both_companies` to `company_user` pivot. |
| `moderator_fcm_tokens` / `ModeratorFcmToken` | **Modify** | `user_fcm_tokens` / `UserFcmToken` | Rename `moderator_id` → `user_id`, add `tenant_id`. |
| `roles` / `Role` | **Retain & Scope** | `roles` / `Role` | Already in SaaS (`tenant_id`, `is_system`). Optionally add `company_id` or keep tenant-wide roles assigned per `company_user.role_id`. |
| `permissions`, `role_permission` | **Retain** | `permissions`, `role_permissions` | Already in SaaS (`module`, `action`, `scope`). Seed all ERP module permissions. |
| `modules` / `Module` | **Replace** | Config / `plan_modules` + Sidebar Helper | Replace DB `modules` table with `PlanModule` entitlements + `MenuHelper` permission-driven sidebar. |
| `users` / `User` (legacy) | **Drop / Replaced** | `users` / `User` | Existing ERP `users` table was unused; SaaS `users` is the unified auth table. |
| `notifications` | **Retain** | `notifications` | Already in SaaS. |

### B. Master Data & Inventory (Phase B & C)
| Existing ERP Table / Model | Action | Target SaaS Table / Model | Scope (`tenant_id` / `company_id`) & Notes |
|---|---|---|---|
| `sites` / `Site` | **Modify** | `sites` / `Site` | Expand SaaS `sites` with `nearby_store_id`/`nearby_store`, `customer_id`, `type`, `work_type`, `budget_amount`, `expected_delivery_date`, `address/city/state/zip/country`, `contact_*`. Add `company_id`. |
| `site_moderator` | **Modify** | `site_user` | Rename `moderator_id` → `user_id`, add `tenant_id`, `company_id`. |
| `stores` / `Store` | **Modify** | `warehouses` / `Warehouse` | Align SaaS `warehouses` with ERP `stores` (`code`, `manager_id`→`user_id`, `phone`, `email`, `address`, `is_island`, `is_active`, `created_by`, `company_id`). |
| `customers` / `Customer` | **Modify** | `customers` / `Customer` | Add `company_id`, `notes`, `opening_balance`, `current_balance` to SaaS `customers`. |
| `suppliers` / `Supplier` | **Modify** | `suppliers` / `Supplier` | Add `company_id`, `supplier_type`, `slug`, `gst_no`, `tin_number`, `description` to SaaS `suppliers`. |
| `categories` / `Category` | **Modify** | `categories` / `Category` | **Remove global `company_id = NULL`!** Scope to `tenant_id` (shared within tenant) + optional `company_id`. |
| `units` / `Unit` | **Modify** | `units` / `Unit` | **Remove global `company_id = NULL`!** Scope to `tenant_id` + optional `company_id`. |
| `products` / `Product` & `Material` | **Modify** | `products` / `Product` | **Remove global `company_id = NULL`!** Expand SaaS `products` with `is_product` (0/1/2), `type`, `purchase_unit`, `conversion_rate`, `store`, `store_manager_id`, `low_stock_threshold`, `store_stock_settings`, `available_qty`. Scope to `tenant_id` + `company_id`. |
| `product_images` / `ProductImage` | **New in SaaS** | `product_images` / `ProductImage` | Add `tenant_id`, `company_id`. |
| `product_materials` / `ProductMaterial` | **New in SaaS** | `product_materials` / `ProductMaterial` | BOM pivot (`product_id`, `material_id`, `quantity`, `unit_type`, `tenant_id`, `company_id`). |
| `stocks` / `Stock` | **Modify** | `inventory_stocks` + `stock_movements` | SaaS `inventory_stocks` holds current snapshot; add `stock_movements` (or port `stocks` ledger) with `tenant_id`, `company_id`, `warehouse_id`/`location`, `reference_type/id`, `adjustment_type`, `quantity`, `notes`. |
| `stock_transfers`, `stock_transfer_products` | **Modify** | `warehouse_transfers`, `warehouse_transfer_items` | Expand SaaS `warehouse_transfers` to support multi-item lines, `from_site_id`/`to_site_id`, `transfer_status`, `expected_delivery_date`, `company_id`. |
| `inter_company_stock_transfers` & `_items` | **New in SaaS** | `inter_company_stock_transfers` & `_items` | Scope strictly within **same `tenant_id`** (`from_company_id` → `to_company_id`, both belonging to `tenant_id`). |

### C. Purchases, Orders, LPOs, Wastages & Returns (Phase C)
| Existing ERP Table / Model | Action | Target SaaS Table / Model | Scope & Redesign Notes |
|---|---|---|---|
| `product_purchases` & `_items` | **Modify** | `purchases` & `purchase_items` | Expand SaaS `purchases` with `site_id`, `generated_order_id`, `other_charges`, `vat_percent`, `vat_amount`, `currency`, `exchange_rate`, `stock_location`, `company_id`. |
| `orders`, `order_products` | **New in SaaS** | `orders`, `order_items` | Distinct from `sales`; add `tenant_id`, `company_id`, `product_status` JSON, `is_lpo`, `is_custom_product`, `is_transport`, `driver_name`, `vehicle_number`, `generated_purchase_id`, `deduction_store`. |
| `order_custom_products` & `_images` | **New in SaaS** | `order_custom_products` & `_images` | Add `tenant_id`, `company_id`. |
| `deliveries` / `Delivery` | **New in SaaS** | `deliveries` / `Delivery` | Add `tenant_id`, `company_id`. |
| `print_notes` / `PrintNote` | **New in SaaS** | `print_notes` / `PrintNote` | Add `tenant_id`, `company_id`. |
| `wastages`, `wastage_products` | **Modify** | `wastages`, `wastage_items` | Expand SaaS `wastages` with `type` (`site_wastage`\|`store_wastage`), `order_id`, `store_id`, `status`, `adjust_stock`, `stock_location`, `company_id`. |
| `order_returns`, `order_return_items` | **Modify** | `order_returns` & `_items` (or `sale_returns`) | Expand with `order_id`, `site_id`, `warehouse_id`, `type`, `status`, `adjust_stock`, `stock_location`, `company_id`. |

### D. Commercial: Quotations, Aluminium, CPOs & Invoices (Phase C)
| Existing ERP Table / Model | Action | Target SaaS Table / Model | Scope & Redesign Notes |
|---|---|---|---|
| `quotations`, `quotation_items`, `_audits`, `_follow_ups`, `_pdfs` | **New in SaaS** | Same names | Add `tenant_id`, `company_id`. Remove cross-company FK bypass on `site_id`/`created_by`. |
| `aluminium_profile_systems`, `_parts`, `_default_rates`, `_default_rate_settings`, `_frame_templates` | **New in SaaS** | Same names | Add `tenant_id`, `company_id`. Fix missing `config/company.php` scoping on `aluminium_frame_templates`. |
| `customer_purchase_orders` & `_items` | **New in SaaS** | `customer_purchase_orders` & `_items` | Add `tenant_id`, `company_id`. |
| `sales_invoices` & `_items` | **Modify** | `sales_invoices` & `_items` (or expand `sales`) | Add `tenant_id`, `company_id`, `customer_purchase_order_id`, `site_order_id`, `quotation_id`, `confirmed_at`. |

### E. Finance & Accounting (Phase D)
| Existing ERP Table / Model | Action | Target SaaS Table / Model | Scope & Redesign Notes |
|---|---|---|---|
| `expense_categories` | **New in SaaS** | `expense_categories` | Add `tenant_id`, `company_id`. |
| `finance_payments`, `_items`, `_notes` | **Modify** | `erp_payments`, `erp_payment_items`, `erp_payment_notes` | Expand SaaS `erp_payments` with `kind` (`customer_receipt\|supplier_payment\|expense_payment`), `order_id`, `sales_invoice_id`, `product_purchase_id`, `expense_category_id`, `cash_in_hand_id`, `withholding_vat_*`, `withholding_tax_*`, `status` (`draft\|confirmed`), `company_id`. |
| `cash_in_hands`, `cash_in_hand_transactions` | **New in SaaS** | Same names | Add `tenant_id`, `company_id`, `user_id` (was `moderator_id`). |
| `bank_accounts` | **Modify** | `bank_accounts` | Add `company_id`, `branch`, `swift_code`, `branch_code`, `payment_type`, `opening_balance_date`, `is_default`. |
| `bank_statements`, `bank_statement_lines` | **New in SaaS** | Same names | Add `tenant_id`, `company_id` (also on `bank_statement_lines`!). |
| `taxes`, `currencies` | **New in SaaS** | `taxes`, `currencies` | Add `tenant_id`, `company_id`. |
| `credit_debit_notes`, `_items`, `_audits` | **New in SaaS** | Same names | Add `tenant_id`, `company_id`. |
| `accounting_entries`, `party_ledger_entries`, `invoice_settlements`, `document_number_sequences`, `note_workflow_settings` | **New in SaaS** | Same names | Add `tenant_id`, `company_id`. |
| `gl_accounts`, `journal_entries`, `journal_lines` | **Modify / New** | `accounts` (expand to `gl_accounts`), `journal_entries`, `journal_lines` | Add `tenant_id`, `company_id` to **all three** (including `journal_lines`!). Key `GlAccountMapper` cache by `company_id`. |
| `opening_balance_batches`, `opening_balance_lines` | **New in SaaS** | Same names | Add `tenant_id`, `company_id` to both. |
| `company_assets` | **New in SaaS** | `company_assets` | Add `tenant_id`, `company_id`. |

---

## 3. SaaS Migration Risks & Duplicate Data Risks

1. **Critical Data Leak in Existing ERP (`config/company.php`):** 11 `BelongsToCompany` tables (`gl_accounts`, `journal_entries`, `opening_balance_batches`, `sales_invoices`, `sales_invoice_items`, `customer_purchase_orders`, `customer_purchase_order_items`, `expense_categories`, `aluminium_frame_templates`, `quotation_audits`, `quotation_follow_ups`) are unscoped on reads. In SaaS, use a mandatory `BelongsToTenant` + `BelongsToCompany` trait on **every** business model (and add `tenant_id` + `company_id` to child line tables).
2. **Global `shared_tables` Leak:** `products`, `categories`, `units`, `product_images`, `product_materials` must **never** use `company_id = NULL` globally across tenants. Scope them to `tenant_id` (and optionally `company_id` or tenant-level shared catalog).
3. **Hardcoded `Hari Builder` / `Hari Enterprise`:** Remove `CompanyModules::kind()` and `HariSupplierPurchaseService` name-matching; replace with subscription `PlanModule` entitlements + configurable inter-company transfer settings within the same `tenant_id`.
4. **`GlAccountMapper` Cache Collision:** Key static/instance GL account caches by `"{$companyId}:{$code}"`.
5. **Duplicate Stock & Journal Postings:** Preserve all 9 duplicate-posting guards (`JournalPostingService::postIfNew`, `purchaseStockAlreadyReceived`, `OrderWorkflowService` active `Stock` check, `LpoStockDeductionService` note/status guard, `CustomerPurchaseOrderService` first-transition guard, `WastageReturnStockService` clear-and-repost, `DepreciationService` `assetId*1_000_000+YYYYMM`, `CreditDebitNoteService` `posted_at` lock).
6. **Child Table Scoping:** `journal_lines`, `opening_balance_lines`, `bank_statement_lines`, `finance_payment_items`, `finance_payment_notes` must carry `tenant_id` and `company_id` so aggregate queries (`TrialBalanceService`, `JournalPostingService::sumByType`) never leak across tenants.

---

## 4. Missing / Undocumented Functionality (Discovered vs `docs/modules-fields-and-workflow.md`)

The existing Gujarati documentation (`docs/modules-fields-and-workflow.md`) omitted or under-documented:
1. **Quotations & Aluminium Suite** (`quotations`, `quotation_items`, `quotation_audits`, `quotation_follow_ups`, `quotation_pdfs`, `aluminium_profile_systems`, `aluminium_profile_parts`, `aluminium_default_rates`, `aluminium_default_rate_settings`, `aluminium_frame_templates`, `FrameBuilderService`).
2. **Customer Purchase Orders** (`customer_purchase_orders`, `customer_purchase_order_items`) and their link to `SalesInvoice` & `Quotation`.
3. **Inter-Company Stock Transfers** (`inter_company_stock_transfers`, `inter_company_stock_transfer_items`) and `HariSupplierPurchaseService` auto-creating Builder purchases/orders from Enterprise orders.
4. **Opening Balances, Trial Balance, Balance Sheet, Withholding Registers** (`opening_balance_batches`, `opening_balance_lines`, `TrialBalance`, `BalanceSheet`, `WithholdingRegister`).
5. **Print Notes** (`print_notes`), **Document Number Sequences** (`document_number_sequences`), **Note Workflow Settings** (`note_workflow_settings`), **Currencies** (`currencies`), **Invoice Settlements** (`invoice_settlements`), **Party Ledger Entries** (`party_ledger_entries`), **Accounting Entries** (`accounting_entries`).
6. **API v1 Endpoints** (Site/Store/Transport/Wastage-Return/Quotation/Aluminium/Report APIs + signed 5-min export links).
7. **Scheduled Tasks & Queued Jobs** (`pdf-exports:cleanup`, `quotations:notify-follow-ups`, `GenerateStockReportPdfJob`, `ImportProductImagesJob`).

---

## 5. Summary Metrics & Recommended Implementation Order

- **Total Sidebar Sections:** 17 (+ 22 hidden/disabled/route-only admin modules + API v1)
- **Total Models Discovered:** 70
- **Total Database Tables Discovered:** 83
- **Total Database Fields (Columns) Discovered:** 1,068

### Recommended Implementation Order
1. **Phase A – SaaS Core & Company Architecture:** `tenants`, `companies`, `company_user`, `domains`, `company_domain`, `TenantContext` + `CompanyContext` middleware, company switching, company-scoped settings/branding, tests.
2. **Phase B – ERP Core & Master Data:** Dashboard → Sites → Customers → Warehouses → Categories & Units → Products & Materials → Suppliers (one module at a time, TailAdmin UI, tests).
3. **Phase C – Inventory & Operations:** Stock ledger & movements → Stock Transfers (store/site/inter-company) → Purchases & receiving → Orders, LPOs & Custom Products → Invoices → Wastages & Returns (plus Quotations/CPOs/Aluminium if enabled by plan).
4. **Phase D – Finance & Accounting:** Expense Categories → Bank Accounts & Taxes → Cash In-Hand → Payments (Customer/Supplier/Expense + WHT) → Bank Statements → Credit & Debit Notes → GL Accounts, Journal Entries, Opening Balances → Account Overview, Statements, Assets & Depreciation.
5. **Phase E – Reports & Analytics:** Stock & Current/Low Stock → Daily Orders → Wastage & Return → Site-Wise & Site Products → Most Ordered Material → Supplier Purchase → Customer-Wise → Profit & Loss (+ Balance Sheet / Trial Balance / Withholding Registers).
6. **Phase F – SaaS Integration & Final Validation:** Plan module entitlements, user/site/storage limits, subscription expiry gates, custom domain branding, end-to-end multi-tenant/multi-company verification.
