# Profit & Loss Report — Existing ERP Audit (Source of Truth)

**Status:** Audit complete — **implementation started/complete in SaaS**  
**Existing ERP (READ-ONLY):** `/var/www/html/Construction-Building-ERP`  
**Target SaaS:** `/var/www/html/Construction-Building-ERP-SaaS`  
**Audit date:** 2026-04-18  

This document describes the **actual** Profit & Loss report in the existing ERP. SaaS implementation must match these formulas and sections. Do not invent alternative accounting (e.g. sales revenue P&L) unless product owners explicitly approve a deviation.

---

## 1. What this report is (and is not)

| Question | Answer from existing code |
|----------|---------------------------|
| Report type | **Site Budget Profit & Loss** |
| Formula | `Profit/Loss = Site Budget − Purchases (incl. VAT) − Direct Store Orders − Confirmed Site Expenses` |
| Includes sales / invoices / AR? | **No** |
| Includes wastage / returns / COGS journals? | **No** (except WAC fallback for zero-total direct orders) |
| Includes classic income statement (Revenue − COGS − OpEx)? | **No** |
| Service | `App\Services\SiteBudgetProfitLossService` |
| UI | Livewire `App\Src\Admin\Modules\Accounts\ProfitLoss` |

Footer copy on the screen (verbatim intent):

> Profit / Loss = Site Budget − Purchases (incl. VAT & other charges) − Direct Store Orders (excluding orders auto-converted from Purchases) − Confirmed Site Expenses.

---

## 2. Routes, menu, permissions

| Item | Existing ERP |
|------|----------------|
| Route URL | `/admin/accounts/profit-loss` |
| Route name | `admin.accounts.profit-loss` |
| File | `app/Src/Admin/Infrastructure/routes.php` (~257) |
| Middleware | `permission:profit_loss` |
| Menu | `app/Support/AccountsMenu.php` → Account Overview → **Profit & Loss** |
| Dashboard reuse | `app/Src/Admin/Modules/Profile/Dashboard.php` also calls `SiteBudgetProfitLossService::report($from, $to)` when user has `profit_loss` |

---

## 3. UI structure (exact sections)

**View:** `resources/views/admin/Accounts/views/profit-loss.blade.php`  
**PDF:** `resources/views/admin/Accounts/pdfs/profit-loss.blade.php`  
**Component:** `app/Src/Admin/Modules/Accounts/ProfitLoss.php`

### 3.1 Filters

| Filter | Property | Default | Behavior |
|--------|----------|---------|----------|
| Financial year | `year` (`WithAccountsYear`) | Session `accounts_year_{companyId}` or current calendar year | Changing year resets `from`/`to` to year start/end |
| From date | `from` | `AccountsYear::start(year)` = Jan 1 | Livewire `wire:model.live` |
| To date | `to` | `AccountsYear::end(year)` = Dec 31 | If `to < from`, clamp `to = from` end of day |
| Site | `siteId` (string, empty = all) | All sites | Live select; site name click drills into one site |

**Accounts year helper:** `app/Support/AccountsYear.php` — calendar year (not fiscal offset).

### 3.2 Summary tiles (5 cards)

Currency symbol from `Currency::defaultSymbol()`.

1. **Site Budget** (`totals.budget`)
2. **Purchases (incl. VAT)** (`totals.purchases`) — danger styling
3. **Direct Store Orders** (`totals.direct_orders`) — danger styling
4. **Expenses** (`totals.expenses`) — danger styling
5. **Profit** or **Loss** (`abs(totals.profit_loss)`) — green if ≥ 0, red if &lt; 0; label switches Profit/Loss

### 3.3 Main table (all sites or filtered site)

Columns (default currency):

| Site | Budget | Purchases | Direct Store Orders | Expenses | Profit / Loss |

- Row: per site  
- Footer: **Total** (sum of site rows)  
- Negative P&L shown with leading `-` and danger class  
- When `siteId` empty, site name is a button that sets `siteId` (drill-down)

### 3.4 Detail sections (only when one site selected)

Three tables, only if `siteId !== ''`:

1. **Purchases (incl. VAT)**  
   Columns: Purchase #, Date (`d/m/Y`), Converted Order (`Order #{id}` or —), Amount  
2. **Direct Store Orders (excluding purchase-converted orders)**  
   Columns: Order #, Date, Status badge, Amount  
3. **Confirmed Site Expenses**  
   Columns: Payment #, Date, Category, Amount  

Detail rows are empty arrays when viewing all sites (service only fills details for the selected site).

### 3.5 Exports

| Format | Method | Implementation |
|--------|--------|----------------|
| Excel | `exportExcel()` | Maatwebsite Excel via `DailyOrdersReportExport`; sheets as flat rows: summary table + optional detail blocks with section titles/headings |
| PDF | `exportPdf()` | DomPDF `admin.Accounts.pdfs.profit-loss`, **A4 landscape**; summary + detail sections when single site |
| Print | Via PDF | No separate browser-print-only action beyond PDF |

Filename pattern: `profit-loss-{Ymd}-{Ymd}[-site{id}].xlsx|.pdf`

Excel/PDF summary headings:

`Site | Budget (SYM) | Purchases (SYM) | Direct Store Orders (SYM) | Expenses (SYM) | Profit / Loss (SYM)`

---

## 4. Calculation engine (exact formulas)

**File:** `app/Services/SiteBudgetProfitLossService.php`  
**Method:** `report(Carbon $from, Carbon $to, ?int $siteId = null): array`

All money values rounded with `money()` = `round($value, 2)`.

### 4.1 Master formula (per site)

```
budget           = Site.budget_amount
purchases        = Σ purchase.toDefaultAmount(total_amount)   // period + site rules below
direct_orders    = Σ resolveOrderAmount(order)                // period + site + exclusion rules
expenses         = Σ FinancePayment.amount                    // confirmed expense payments
total_deductions = purchases + direct_orders + expenses
profit_loss      = budget - total_deductions
```

Company totals = sum of per-site fields (then re-rounded).

### 4.2 Sites query

```php
Site::query()
  ->when($siteId, fn ($q) => $q->whereKey($siteId))
  ->orderBy('name')
  ->get(['id', 'name', 'budget_amount']);
```

- Budget is **not** date-filtered (full site budget, not period-prorated).  
- Sites with zero activity still appear (budget may be &gt; 0, costs 0).

### 4.3 Purchases

**Model:** `ProductPurchase`  
**Rules:**

| Rule | Code |
|------|------|
| Status | `status = true` (boolean confirmed/active) |
| Site required | `whereNotNull('site_id')` |
| Date | `purchase_date` between `$fromDate` and `$toDate` (date strings) |
| Optional site | `site_id = $siteId` |
| Amount | `$purchase->toDefaultAmount((float) $purchase->total_amount)` |

**Currency:** `toDefaultAmount` = `round(purchaseAmount * paymentRate(), 2)` where rate = `exchange_rate` if &gt; 0 else 1.  
**Includes VAT / other charges:** yes — `total_amount` is the purchase grand total (incl. VAT & other charges).  
**Fields used for details:** `id`, `purchase_number`, `purchase_date`, `generated_order_id`, converted amount.

### 4.4 Direct store orders

**Model:** `Order` with `products` relation  
**Inclusion:**

| Rule | Code |
|------|------|
| Site required | `whereNotNull('site_id')` |
| Not from purchase | `whereNull('generated_purchase_id')` |
| Not already converted from a purchase | Exclude IDs in `ProductPurchase.generated_order_id` (any purchase, optionally same site filter) |
| Status | `SiteTotalProductReportService::issuedOrderStatuses()` = `approved`, `outfordelivery`, `delivered` |
| Date | `created_at` between `$from->startOfDay()` and `$to->endOfDay()` |
| Optional site | `site_id = $siteId` |

**Amount resolution** — `resolveOrderAmount(Order $order, array $wacCosts)` (priority order):

1. If `grand_total > 0.009` → use `grand_total`
2. Else if `subtotal > 0.009` OR `other_charges > 0.009` → `subtotal + other_charges + total_vat`
3. Else sum line items:
   - Prefer `pivot.line_amount` if &gt; 0
   - Else `qty * (pivot.unit_price ?? product.selling_price ?? wacCosts[product_id] ?? 0)`

**WAC fallback:** If any included order has both `grand_total` and `subtotal` ≤ 0.009, call `InventoryValuationService::currentUnitCosts()` once:

```
WAC[product_id] = SUM(purchase_item.quantity * unit_price) / SUM(quantity)
  where quantity > 0, grouped by product_id
```

(`app/Services/InventoryValuationService.php::currentUnitCosts`)

### 4.5 Confirmed site expenses

**Model:** `FinancePayment`  
**Rules:**

| Rule | Code |
|------|------|
| Kind | `expense_payment` (`FinancePaymentKindEnum::ExpensePayment`) |
| Status | `confirmed` |
| Site required | `whereNotNull('site_id')` |
| Date | `payment_date` between from/to date strings |
| Optional site | `site_id = $siteId` |
| Amount | raw `(float) amount` (treated as default currency; no FX on expense payments in this service) |
| Category label | `expenseCategory.name` else `expense_category` else `'Expense'` |

**Not used:** standalone `Expense` ledger rows (if any exist outside finance payments).

### 4.6 Return payload shape

```php
[
  'sites' => [
    [
      'site_id', 'site_name',
      'budget', 'purchases', 'direct_orders', 'expenses',
      'total_deductions', 'profit_loss',
    ],
    // ...
  ],
  'totals' => [ /* same money keys */ ],
  'details' => [
    'purchases' => [ ['id','number','date','amount','order_id'], ... ],  // only if siteId set
    'direct_orders' => [ ['id','date','status','amount'], ... ],
    'expenses' => [ ['id','number','date','category','amount'], ... ],
  ],
]
```

---

## 5. Models / tables involved

| Concept | Legacy model / table | Key columns |
|---------|----------------------|-------------|
| Site budget | `Site` / `sites` | `budget_amount` |
| Purchases | `ProductPurchase` / product purchases | `site_id`, `status`, `purchase_date`, `total_amount`, `currency`, `exchange_rate`, `generated_order_id`, `purchase_number` |
| Orders | `Order` / `orders` | `site_id`, `generated_purchase_id`, `status`, `created_at`, `grand_total`, `subtotal`, `other_charges`, `total_vat` + product pivot |
| Expense payments | `FinancePayment` / `finance_payments` | `kind`, `status`, `site_id`, `payment_date`, `amount`, `number`, `expense_category_id` |
| WAC | `ProductPurchaseItem` | `product_id`, `quantity`, `unit_price` |
| Default currency symbol | `Currency::defaultSymbol()` | company default |

---

## 6. Multi-currency rules (must preserve)

1. **Purchases:** always convert with historical `toDefaultAmount()` / `exchange_rate` — never sum raw foreign amounts across currencies.  
2. **Expense payments:** amounts already stored in default currency in this report.  
3. **Orders:** use stored `grand_total` / rebuilt totals (assumed company default in legacy).  
4. **Budget:** `budget_amount` is in company default context (legacy has no separate budget FX in this service).  
5. **Display:** all columns labeled with default currency symbol.

---

## 7. Automated tests in existing ERP

**File:** `tests/Unit/PurchaseToOrderAndProfitLossTest.php`

- `test_site_budget_profit_loss_resolves_direct_order_amounts` verifies `resolveOrderAmount` priority:
  - `grand_total` wins when set
  - line qty × selling_price when totals null
  - `subtotal + other_charges + total_vat` when grand_total null but charges present

SaaS tests must cover the same amount-resolution rules plus full `report()` aggregation, site filter, purchase FX conversion, order double-count exclusion, and export content.

---

## 8. SaaS current state (gaps)

| Area | SaaS today | Gap vs legacy |
|------|------------|---------------|
| Route | `GET /app/reports/profit-loss` → **JSON only** | Need HTML screen + exports |
| Service | `ErpReportService::siteBudgetProfitLoss` | Incomplete formula / fields |
| Budget field | `sites.estimated_budget` | Maps to legacy `budget_amount` |
| Purchase status | `status = 'received'` | Maps to legacy `status = true` |
| Purchase amount | **raw `sum(total_amount)`** | Must use `toDefaultAmount` / `base_currency_amount` |
| Direct orders | `sum(grand_total)` only | Missing WAC/subtotal/line fallback |
| Order dedup | only `generated_purchase_id IS NULL` | Missing exclude `generated_order_id` from purchases |
| Expenses | confirmed `FinancePayment` expense_payment | Align (OK directionally) |
| Details | none | Need purchase/order/expense detail tables |
| Filters UI | none | year / from / to / site |
| Summary cards | none on dedicated page | 5 tiles |
| Excel / PDF | none | Required |
| Menu | **no P&L item** | Add under Reports (or Accounting) |
| Site access | **not** using `SiteAccessService` | Must scope permitted sites |
| Tenant/company | global scopes present | Keep + explicit where needed |
| WAC service | **missing** | Port `currentUnitCosts` (or equivalent) |
| Permission | `reports.view` | Use `reports.view` (+ `reports.export` for downloads if enforced) |
| Overview “Net Profit” card | Sales − purchases − expenses − wastage | **Different metric** — do not replace Site Budget P&L; label clearly or leave as separate KPI |

### Field mapping (implementation checklist)

| Legacy | SaaS |
|--------|------|
| `Site.budget_amount` | `Site.estimated_budget` |
| `ProductPurchase` | `Purchase` |
| `purchase_number` | `reference_no` |
| `status = true` | `status = 'received'` (confirm against receiving workflow; do not invent other statuses) |
| `FinancePayment` expense | Same model/kind |
| `Currency::defaultSymbol()` | Company `default_currency_code` + `Money`/`Currency` helpers |
| Permission `profit_loss` | `reports.view` / module `reports` |

---

## 9. Proposed SaaS implementation plan (after approval only)

1. Add `App\Services\Erp\SiteBudgetProfitLossService` porting legacy logic 1:1 (including WAC helper).  
2. Replace/deprecate incomplete `ErpReportService::siteBudgetProfitLoss` to call the new service.  
3. HTML page: `ReportController@profitLoss` → Blade with filters, tiles, table, site drill-down details.  
4. Exports: CSV/Excel + print/PDF using existing inventory report patterns (`filter-toolbar`, export routes, print view) — **no inline CSS/JS in Blade**; assets in Vite modules.  
5. Menu entry + optional link from Reports Overview.  
6. Enforce `SiteAccessService` + tenant/company scopes.  
7. Feature tests mirroring legacy amount resolution + full aggregation + auth/site isolation + export.  

**Out of scope for this task:** Balance Sheet, Trial Balance, classic revenue P&L, changing Reports Overview sales-based KPI formula (unless requested).

---

## 10. Source file index (legacy — do not modify)

| Role | Path |
|------|------|
| Service | `Construction-Building-ERP/app/Services/SiteBudgetProfitLossService.php` |
| WAC | `Construction-Building-ERP/app/Services/InventoryValuationService.php` |
| Order statuses | `Construction-Building-ERP/app/Services/SiteTotalProductReportService.php` |
| Livewire UI | `Construction-Building-ERP/app/Src/Admin/Modules/Accounts/ProfitLoss.php` |
| Blade UI | `Construction-Building-ERP/resources/views/admin/Accounts/views/profit-loss.blade.php` |
| PDF | `Construction-Building-ERP/resources/views/admin/Accounts/pdfs/profit-loss.blade.php` |
| Year helper | `Construction-Building-ERP/app/Support/AccountsYear.php` |
| Routes | `Construction-Building-ERP/app/Src/Admin/Infrastructure/routes.php` |
| Menu | `Construction-Building-ERP/app/Support/AccountsMenu.php` |
| Unit tests | `Construction-Building-ERP/tests/Unit/PurchaseToOrderAndProfitLossTest.php` |

---

## 11. Approval gate

**Implementation must not start until this audit is approved.**

Please confirm:

1. Port **Site Budget P&L** exactly (not a sales/revenue income statement).  
2. Map `budget_amount` → `estimated_budget` and purchase `status=true` → `received`.  
3. Include WAC fallback + purchase↔order dedup + detail drill-down + Excel/PDF.  
4. Place UI under SaaS **Reports** with `reports.view` (and export permission as applicable).  

Reply with **approve** (and any deviations) to begin implementation.
