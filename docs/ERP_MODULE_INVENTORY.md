# Construction-Building-ERP — Complete Module Inventory

Source inspected: `/var/www/html/Construction-Building-ERP` (read-only).

## 1. Summary Counts

- **Main Sidebar Sections (Active):** 17
- **Active Sidebar Submodules / Leaf Items:** 37 (excluding company-specific hides)
- **Hidden / Disabled / Legacy Sidebar Modules:** 22
- **Backend / Route-Only / API Modules:** 12+ (API v1 controllers, Web/Admin utility routes, Console commands, Jobs)
- **Total Eloquent Models:** 70 (`app/Models/*.php`)
- **Total Database Tables:** 83 (including framework, pivot, and operational tables)
- **Total Database Columns:** 1,068
- **Total Services:** 64 (`app/Services/`)
- **Total Export Classes:** 9 (`app/Exports/`)
- **Total Import Classes:** 2 (`app/Imports/`)
- **Total Scheduled Tasks:** 2 (`app/Console/Kernel.php`)

---

## 2. Sidebar Architecture & Company-Based Filtering

- **Blade Entry:** `resources/panel/views/partials/sidebar/main.blade.php` → `_menu.blade.php` → `<x-panel::sidebar.modules/>` → `resources/panel/views/components/sidebar/modules.blade.php` (and `resources/panel/views/tailadmin/sidebar.blade.php`).
- **Query (`App\Models\Module::getModulesByUser`):**
  - Loads `is_active = true` and `whereNull('parent_id')`, eager-loads active `children` ordered by `order`.
  - Excludes `CompanyModules::moduleUniqueNamesToHide()` per active company:
    - **Hari Builder (`hari-builder`):** hides `admin.quotations`, `admin.customer-purchase-orders`, `admin.customer-sale`, `admin.customer-sales`.
    - **Hari Enterprise (`hari-enterprise`):** hides `admin.orders.items`, `admin.lpo`, `admin.print-notes` (keeps `admin.orders` parent so `admin.invoices` remains visible).
  - Full-access roles (`grantsEveryPermission()` — `super_admin` or `admin`) see all active company-allowed modules; other roles are filtered via `Module::getModulePermissionMap()` (`CustomerSaleMenu::permissionMap()`, `AluminiumMenu::permissionMap()`, `AccountsMenu::permissionMap()`, plus core map).
  - `modules.blade.php` and `tailadmin/sidebar.blade.php` explicitly skip `admin.stocks` (`@continue`) and append a Blade-only **Companies** link (`admin.companies.index`) when `$sidebarUser->isPlatformSuperAdmin()`.

---

## 3. All 17 Main Sidebar Sections & Submodules

| # | Section Name | `unique_name` | Order | Route / Accordion | Permission | Active Children | Hidden / Inactive Children |
|---|---|---|---|---|---|---|---|
| 1 | **Dashboard** | `admin.dashboard` | 1 | `admin.dashboard` | `dashboard` | — | — |
| 2 | **Sites** | `admin.sites` | 2 | `admin.sites.index` | `settings` | — | — |
| 3 | **Customers** | `admin.customers` | 3 | `admin.customers.index` | `customers` | — | — |
| 4 | **Products** | `admin.products` | 4 | Accordion | `products` | Materials (`admin.materials`), Products (`admin.products.items`), Categories & Units (`admin.categories` + `admin.units.*`) | Stock Transfers (`admin.stock-transfers`), Company Stock Transfer (`admin.inter-company-stock-transfers`) |
| 5 | **Suppliers** | `admin.suppliers` | 5 | Accordion | `suppliers` | Suppliers (`admin.suppliers.items`), Purchases (`admin.product-purchases`) | — |
| 6 | **Orders** | `admin.orders` | 6 | Accordion | `orders` | Orders (`admin.orders.items`)*, LPOs (`admin.lpo`)*, Invoices (`admin.invoices` — activated via migration `2026_11_27_110500`) | Print Notes (`admin.print-notes`)* |
| 7 | **Expense** | `admin.accounts-expense` | 7 | Accordion (`AccountsMenu`) | `expense_payments` | Expense Payment (`admin.accounts.expense-payments`), Expense Categories (`admin.accounts.expense-categories`) | — |
| 8 | **Wastages** | `admin.wastages` | 8 | `admin.wastages.index` | `wastages` / `wastage` | — | — |
| 9 | **Returns** | `admin.returns` | 9 | `admin.returns.index` | `returns` | — | — |
| 10 | **Warehouses** | `admin.stores` | 10 *(5 in DB via migration `2026_11_27_110800`)* | `admin.stores.index` | `stores` | — | — |
| 11 | **Payments** | `admin.accounts-payments` | 11 | Accordion (`AccountsMenu`) | `customer_payments` | Customer Payment (`admin.accounts.customer-payments`), Supplier Payment (`admin.accounts.supplier-payments`), Cash In-hand (`admin.accounts.cash-in-hand`) | — |
| 12 | **Bank Account** | `admin.accounts-bank` | 12 | Accordion (`AccountsMenu`) | `bank_accounts` | Bank Accounts (`admin.accounts.bank-accounts`), Tax (`admin.accounts.taxes`), Credit Notes (`admin.credit-notes`), Debit Notes (`admin.debit-notes`) | Currencies (`admin.accounts.currencies` → redirects to `/admin/company-settings`) |
| 13 | **Statements** | `admin.accounts-statements` | 13 | Accordion (`AccountsMenu`) | `bank_statements` | Bank Statements (`admin.accounts.bank-statements`), Customer Statements (`admin.accounts.customer-statements`), Supplier Statements (`admin.accounts.supplier-statements`), Creditor Report (`admin.accounts.credit-report`), Debitor Report (`admin.accounts.debit-report`) | Supplier Withholding VAT (`admin.accounts.supplier-withholding-vat`), Customer Withholding VAT (`admin.accounts.customer-withholding-vat`), Customer Withholding TAX (`admin.accounts.customer-withholding-tax`) |
| 14 | **Account Overview** | `admin.accounts-overview` | 14 | Accordion (`AccountsMenu`) | `account_overview` | Account Overview (`admin.accounts.overview`), Profit & Loss (`admin.accounts.profit-loss`), Assets (`admin.accounts.assets`) | Balance Sheet (`admin.accounts.balance-sheet`), Opening Balances (`admin.accounts.opening-balances`), Trial Balance (`admin.accounts.trial-balance`) |
| 15 | **Reports** | `admin.reports` | 15 | Accordion | `reports` | Stock Report (`admin.reports.stock-report` + `admin.stock.entries`), Current & Low Stock (`admin.reports.current-stock-report`), Wastage & Return (`admin.reports.wastage-report`), Site-Wise (`admin.reports.order-site-wise-report`), Site Products (`admin.reports.site-total-product-report`), Most Ordered Material (`admin.reports.most-ordered-material-report`), Supplier Purchase (`admin.reports.supplier-purchase-report`), Customer-Wise (`admin.reports.customer-wise-report`) | Praslin Stock Report (`admin.reports.island-stock-report` + `admin.reports.island-stock-entries`), Daily Orders (`admin.reports.daily-orders-report`), Return Report (`admin.reports.return-report`, merged as tab in WastageReport) |
| 16 | **Users** | `admin.user-management` | 16 | Accordion | `users` | Users (`admin.users`), Roles (`admin.role-permissions`) | Permissions (`admin.permissions`) |
| 17 | **Configuration** | `admin.manage` | 17 | Accordion (`AluminiumMenu`) | `quotations` | Company Settings (`admin.company-settings`) | — |

*\*Hidden when active company is Hari Enterprise.*

---

## 4. Hidden, Disabled, & Route-Only Admin Modules

| Module / Route | Status | Components / Controllers | Purpose |
|---|---|---|---|
| **Quotations** (`admin.quotations`) | `is_active=false` (hidden in Builder) | `QuotationDatatable`, `QuotationForm`, `QuotationView`, `QuotationPdfController`, `QuotationExportPdfsController`, `QuotationStoredPdfController`, `QuotationExcelController` | Aluminium & general quotations with revisions, PDFs, Excel export, follow-ups |
| **Customer Purchase Orders** (`admin.customer-purchase-orders`) | `is_active=false` (hidden in Builder) | `CustomerPurchaseOrderDatatable`, `CustomerPurchaseOrderForm`, `CustomerPurchaseOrderView` | CPOs converted from Quotations; auto-creates draft SalesInvoice; deducts stock on `out_for_delivery` |
| **Aluminium Profile Catalog & Frame Generator** (`admin.aluminium-profile-catalog`) | `is_active=false` | `AluminiumProfileCatalogDatatable/Form/View`, `AluminiumFrameGenerator`, `AluminiumFrameMaterialExcelController` | Profile systems, parts, frame templates, cut-length & glass estimator |
| **Aluminium Default Rates** (`admin.aluminium-default-rates`) | Deleted from `modules` table; routes active | `AluminiumDefaultRatesForm` | Company-scoped aluminium/glass/labour rates & VAT % |
| **Customer Sale (Legacy)** (`admin.customer-sale`, `admin.customer-sales`) | Legacy hidden | Aliased to `QuotationDatatable/Form/View` | Legacy customer sale entry points |
| **Stock Transfers** (`admin.stock-transfers`) | `is_active=false` | `StockTransferForm` | Store-to-store transfers (mainland ↔ island, hardware ↔ workshop) |
| **Site Transfers** (`admin.site-transfers`) | Route-only (not seeded) | `SiteTransferForm` | Site-to-site material transfers |
| **Inter-Company Stock Transfers** (`admin.inter-company-stock-transfers`) | `is_active=false` | `InterCompanyStockTransferForm` | Transfers stock between companies (creates/maps products in destination) |
| **Direct Praslin Stock** (`admin.direct-praslin-stock.*`) | Route-only | `DirectPraslinStockController` | Direct stock addition to island (`island`) ledger |
| **Print Notes** (`admin.print-notes`) | `is_active=false` | `PrintNoteDatatable`, `PrintNoteView` | Standalone dispatch/driver notes |
| **Stocks** (`admin.stocks`) | Skipped in Blade sidebar | — | Legacy stock menu entry |
| **Currencies** (`admin.accounts.currencies`) | `is_active=false` | Redirects to `admin.company-settings` | Multi-currency management embedded in Company Settings |
| **Balance Sheet** (`admin.accounts.balance-sheet`) | `is_active=false` | `BalanceSheet` | Assets, Liabilities, Equity statement |
| **Trial Balance** (`admin.accounts.trial-balance`) | `is_active=false` | `TrialBalance` | GL Journal TB + Dual-Read comparison |
| **Opening Balances** (`admin.accounts.opening-balances`) | `is_active=false` | `OpeningBalanceDatatable`, `OpeningBalanceForm` | Opening balance batches & bank opening migration |
| **Withholding Registers** (`supplier-withholding-vat`, `customer-withholding-vat`, `customer-withholding-tax`) | `is_active=false` | `WithholdingRegister` | Track & mark paid WHT/WVAT on confirmed payments |
| **Contractor Payments** (`admin.accounts.contractor-payments`) | `is_active=false` | — | Legacy hidden menu |
| **Outstanding Payments** (`admin.accounts.outstanding-payments`) | `is_active=false` | Redirects to `admin.accounts.credit-report.index` | Legacy redirect to Creditor Report |
| **Permissions** (`admin.permissions`) | `is_active=false` | `PermissionDatatable`, `PermissionForm` | Permission CRUD |
| **Companies** (`admin.companies.*`) | Blade-only for Platform SA | `CompanyDatatable`, `CompanyForm` | Company CRUD & provisioning |
| **Product Image Upload** (`admin.product-image-upload.index`) | Route-only | `ProductImageUpload` | Bulk image import/matching |
| **Notifications & Profile** | Route-only | `NotificationCenter`, `Profile`, `ChangePassword` | Bell notifications & user profile |

---

## 5. API Modules (`routes/v1.php` & `routes/v2.php`)

All `/api/v1/*` authenticated routes use `auth:sanctum`, `block.admin.api`, `company.context`.
- **Auth & Profile:** `LoginController` (`login`, `forgotPassword`), `ProfileController` (`me`, `editProfile`, `logout`, `changePassword`).
- **Dashboard:** `DashboardController::dashboard($role, $site_id?)`.
- **Site Management (`api/v1/sites/*`):**
  - `OrderController`: categories/sites, product metadata, `my-site`, order create/update/delete/cancel/list/details, custom product store/update, `assign-transport`, `order/products/status/update`.
  - `QuotationController` & `QuotationItemController`: site quotations CRUD, design, items CRUD, PDFs list/generate/upload/delete.
  - `SiteTransferController`: sites, products, index/show/store/update.
- **Store Management (`api/v1/store/*`):**
  - `StoreOrderController`: `my-site`, `get-orders`, `get-order-details`, `order-status-update`, `order-delete`, `stock`, `calculateCustomProduct`.
  - `StockTransferController`: island stock list/details, store-types, stock-transfer CRUD.
- **Transport Management (`api/v1/transport/*`):**
  - `TransportManagerController`: `get-orders`, `get-order-details`, `order-action` (`outfordelivery` / `delivered`).
- **Wastage & Return (`api/v1/wastage-return`):**
  - `WastageReturnController`: unified CRUD routing `type=wastage|site_wastage|store_wastage` vs `return|site_return|store_return`.
- **Stock Transfers (`api/v1/stock-transfers`):** `StockTransferDetailController` (`index`, `show`).
- **Print Notes (`api/v1/print-notes`):** `PrintNoteController::store`.
- **Aluminium (`api/v1/aluminium`):** `AluminiumController` (`profile-catalog`, `default-rates`).
- **Reports (`api/v1/reports/*`):** `SiteWiseReportController`, `WastageReportController`, `ReturnReportController`, `SiteTotalProductReportController` (JSON + signed 5-min download links for PDF/Excel).
- **API v2 (`api/v2`):** Placeholder group in `routes/v2.php`.

---

## 6. Console Commands, Jobs, Scheduled Tasks, & PDF Controllers

### Scheduled Tasks (`app/Console/Kernel.php`)
1. `pdf-exports:cleanup --days=7` — Daily at `02:00` (`withoutOverlapping()`).
2. `quotations:notify-follow-ups` — Hourly (`withoutOverlapping()`).

### Queued Jobs (`app/Jobs/`)
1. `GenerateStockReportPdfJob` — Async stock report PDF generation (limit 2,000 rows).
2. `ImportProductImagesJob` — Async bulk product image matching/import.

### PDF Controllers & Services
- `CommercialDocumentPdfService` — Shared commercial PDF builder.
- `QuotationPdfController`, `QuotationExportPdfsController`, `QuotationStoredPdfController`
- `SalesInvoicePdfController`
- `CreditDebitNotePdfController`
- `OrderSiteWiseReportPdfController`
