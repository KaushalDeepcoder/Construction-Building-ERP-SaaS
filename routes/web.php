<?php

use App\Http\Controllers\Company\AccountController as CompanyAccountController;
use App\Http\Controllers\Company\BankAccountController as CompanyBankAccountController;
use App\Http\Controllers\Company\BillingController as CompanyBillingController;
use App\Http\Controllers\Company\CategoryController as CompanyCategoryController;
use App\Http\Controllers\Company\CompanyManagementController;
use App\Http\Controllers\Company\CompanySwitchController;
use App\Http\Controllers\Company\CustomerController as CompanyCustomerController;
use App\Http\Controllers\Company\DashboardController as CompanyDashboardController;
use App\Http\Controllers\Company\ErpPaymentController as CompanyErpPaymentController;
use App\Http\Controllers\Company\ExpenseController as CompanyExpenseController;
use App\Http\Controllers\Company\InventoryController as CompanyInventoryController;
use App\Http\Controllers\Company\MaterialController as CompanyMaterialController;
use App\Http\Controllers\Company\OrderController as CompanyOrderController;
use App\Http\Controllers\Company\OrderReturnController as CompanyOrderReturnController;
use App\Http\Controllers\Company\ProductController as CompanyProductController;
use App\Http\Controllers\Company\PurchaseController as CompanyPurchaseController;
use App\Http\Controllers\Company\PurchaseReturnController as CompanyPurchaseReturnController;
use App\Http\Controllers\Company\ReportController as CompanyReportController;
use App\Http\Controllers\Company\RoleController as CompanyRoleController;
use App\Http\Controllers\Company\SaleController as CompanySaleController;
use App\Http\Controllers\Company\SaleReturnController as CompanySaleReturnController;
use App\Http\Controllers\Company\SalesInvoiceController as CompanySalesInvoiceController;
use App\Http\Controllers\Company\SettingsController as CompanySettingsController;
use App\Http\Controllers\Company\SiteBudgetController as CompanySiteBudgetController;
use App\Http\Controllers\Company\SiteController as CompanySiteController;
use App\Http\Controllers\Company\StatementController as CompanyStatementController;
use App\Http\Controllers\Company\SupplierController as CompanySupplierController;
use App\Http\Controllers\Company\SupportTicketController as CompanySupportTicketController;
use App\Http\Controllers\Company\UnitController as CompanyUnitController;
use App\Http\Controllers\Company\UserController as CompanyUserController;
use App\Http\Controllers\Company\WarehouseController as CompanyWarehouseController;
use App\Http\Controllers\Company\WarehouseTransferController as CompanyWarehouseTransferController;
use App\Http\Controllers\Company\WastageController as CompanyWastageController;
use App\Http\Controllers\PlanComparisonController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\DomainController as SuperAdminDomainController;
use App\Http\Controllers\SuperAdmin\InvoiceController;
use App\Http\Controllers\SuperAdmin\PaymentController;
use App\Http\Controllers\SuperAdmin\ProfileController as SuperAdminProfileController;
use App\Http\Controllers\SuperAdmin\ReportController;
use App\Http\Controllers\SuperAdmin\SettingController;
use App\Http\Controllers\SuperAdmin\SubscriptionController;
use App\Http\Controllers\SuperAdmin\SubscriptionPlanController;
use App\Http\Controllers\SuperAdmin\SupportController;
use App\Http\Controllers\SuperAdmin\TenantController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return $user->isSuperAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('company.dashboard');
})->name('home');

Route::get('/plans', [PlanComparisonController::class, 'index'])->name('plans.compare');

Route::middleware(['auth', 'super.admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('tenants', TenantController::class);
        Route::patch('tenants/{tenant}/status', [TenantController::class, 'updateStatus'])->name('tenants.status');

        Route::resource('plans', SubscriptionPlanController::class)->except(['show']);
        Route::patch('plans/{plan}/toggle-status', [SubscriptionPlanController::class, 'toggleStatus'])->name('plans.toggle-status');

        Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'create', 'store', 'show']);
        Route::patch('subscriptions/{subscription}/status', [SubscriptionController::class, 'updateStatus'])->name('subscriptions.status');
        Route::post('subscriptions/{subscription}/change-plan', [SubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
        Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])->name('subscriptions.renew');

        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
        Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('support', [SupportController::class, 'index'])->name('support.index');
        Route::get('support/{ticket}', [SupportController::class, 'show'])->name('support.show');
        Route::put('support/{ticket}', [SupportController::class, 'update'])->name('support.update');

        Route::get('profile', [SuperAdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [SuperAdminProfileController::class, 'update'])->name('profile.update');

        Route::resource('domains', SuperAdminDomainController::class)->except(['edit']);
        Route::post('domains/{domain}/verify', [SuperAdminDomainController::class, 'verify'])->name('domains.verify');
        Route::post('domains/{domain}/tenants', [SuperAdminDomainController::class, 'attachTenant'])->name('domains.attach-tenant');
        Route::delete('domains/{domain}/tenants/{tenant}', [SuperAdminDomainController::class, 'detachTenant'])->name('domains.detach-tenant');
        Route::post('domains/{domain}/companies', [SuperAdminDomainController::class, 'attachCompany'])->name('domains.attach-company');
        Route::delete('domains/{domain}/companies/{company}', [SuperAdminDomainController::class, 'detachCompany'])->name('domains.detach-company');
    });

Route::middleware(['auth', 'tenant.user', 'company.context'])
    ->prefix('app')
    ->name('company.')
    ->group(function () {
        Route::get('/select-company', [CompanySwitchController::class, 'index'])->name('select');
        Route::post('/select-company', [CompanySwitchController::class, 'store'])->name('select.store');

        Route::post('/companies', [CompanyManagementController::class, 'store'])->name('companies.store');
        Route::put('/companies/{company}', [CompanyManagementController::class, 'update'])->name('companies.update');
        Route::delete('/companies/{company}', [CompanyManagementController::class, 'destroy'])->name('companies.destroy');
        Route::post('/companies/{company}/switch', [CompanyManagementController::class, 'switchCompany'])->name('companies.switch');

        Route::get('/support', [CompanySupportTicketController::class, 'index'])->name('support.index');
        Route::post('/support', [CompanySupportTicketController::class, 'store'])->name('support.store');
        Route::get('/support/{ticket}', [CompanySupportTicketController::class, 'show'])->name('support.show');

        Route::middleware('subscription.active')->group(function () {
            Route::get('/dashboard', [CompanyDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/settings', [CompanySettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings', [CompanySettingsController::class, 'update'])->name('settings.update');

            Route::get('/billing', [CompanyBillingController::class, 'index'])->name('billing.index');
            Route::post('/billing/subscribe', [CompanyBillingController::class, 'subscribe'])->name('billing.subscribe');
            Route::post('/billing/payments', [CompanyBillingController::class, 'storePayment'])->name('billing.payments.store');
            Route::get('/billing/invoices/{invoice}', [CompanyBillingController::class, 'showInvoice'])->name('billing.invoices.show');
            Route::get('/billing/payments/{payment}/receipt', [CompanyBillingController::class, 'showReceipt'])->name('billing.payments.receipt');

            Route::resource('users', CompanyUserController::class)->except(['show']);
            Route::resource('roles', CompanyRoleController::class)->only(['index', 'store', 'destroy']);

            Route::middleware('module:sites')->group(function () {
                Route::resource('sites', CompanySiteController::class)->except(['show']);
            });

            Route::middleware('module:customers')->group(function () {
                Route::resource('customers', CompanyCustomerController::class)->except(['show']);
            });

            Route::middleware('module:suppliers')->group(function () {
                Route::resource('suppliers', CompanySupplierController::class)->except(['show']);
            });

            Route::middleware('module:products')->group(function () {
                Route::resource('categories', CompanyCategoryController::class)->only(['index', 'store', 'destroy']);
                Route::resource('units', CompanyUnitController::class)->only(['index', 'store', 'destroy']);
                Route::resource('products', CompanyProductController::class)->except(['show']);
                Route::delete('products/{product}/images/{image}', [CompanyProductController::class, 'destroyImage'])->name('products.images.destroy');
                Route::resource('materials', CompanyMaterialController::class)->except(['show']);
            });

            Route::middleware('module:warehouses')->group(function () {
                Route::resource('warehouses', CompanyWarehouseController::class)->only(['index', 'store', 'destroy']);
            });

            Route::middleware('module:inventory')->group(function () {
                Route::get('inventory', [CompanyInventoryController::class, 'index'])->name('inventory.index');
                Route::post('inventory/adjust', [CompanyInventoryController::class, 'adjust'])->name('inventory.adjust');
                Route::get('warehouse-transfers', [CompanyWarehouseTransferController::class, 'index'])->name('warehouse-transfers.index');
                Route::post('warehouse-transfers', [CompanyWarehouseTransferController::class, 'store'])->name('warehouse-transfers.store');
            });

            Route::middleware('module:purchases')->group(function () {
                Route::get('purchases', [CompanyPurchaseController::class, 'index'])->name('purchases.index');
                Route::post('purchases', [CompanyPurchaseController::class, 'store'])->name('purchases.store');
                Route::get('purchase-returns', [CompanyPurchaseReturnController::class, 'index'])->name('purchase-returns.index');
                Route::post('purchase-returns', [CompanyPurchaseReturnController::class, 'store'])->name('purchase-returns.store');
            });

            Route::middleware('module:sales')->group(function () {
                Route::get('sales', [CompanySaleController::class, 'index'])->name('sales.index');
                Route::post('sales', [CompanySaleController::class, 'store'])->name('sales.store');
                Route::get('sale-returns', [CompanySaleReturnController::class, 'index'])->name('sale-returns.index');
                Route::post('sale-returns', [CompanySaleReturnController::class, 'store'])->name('sale-returns.store');

                Route::get('orders', [CompanyOrderController::class, 'index'])->name('orders.index');
                Route::post('orders', [CompanyOrderController::class, 'store'])->name('orders.store');
                Route::post('orders/{order}/approve', [CompanyOrderController::class, 'approve'])->name('orders.approve');
                Route::post('orders/{order}/deliver', [CompanyOrderController::class, 'deliver'])->name('orders.deliver');
                Route::post('orders/{order}/complete', [CompanyOrderController::class, 'complete'])->name('orders.complete');
                Route::post('orders/{order}/reject', [CompanyOrderController::class, 'reject'])->name('orders.reject');

                Route::get('lpos', [CompanyOrderController::class, 'index'])->name('lpos.index');

                Route::get('invoices', [CompanySalesInvoiceController::class, 'index'])->name('invoices.index');
                Route::post('invoices', [CompanySalesInvoiceController::class, 'store'])->name('invoices.store');
                Route::post('invoices/{invoice}/confirm', [CompanySalesInvoiceController::class, 'confirm'])->name('invoices.confirm');

                Route::get('returns', [CompanyOrderReturnController::class, 'index'])->name('returns.index');
                Route::post('returns', [CompanyOrderReturnController::class, 'store'])->name('returns.store');
                Route::post('returns/{orderReturn}/approve', [CompanyOrderReturnController::class, 'approve'])->name('returns.approve');
            });

            Route::middleware('module:wastage')->group(function () {
                Route::get('wastage', [CompanyWastageController::class, 'index'])->name('wastage.index');
                Route::post('wastage', [CompanyWastageController::class, 'store'])->name('wastage.store');
            });

            Route::middleware('module:expenses')->group(function () {
                Route::get('expenses', [CompanyExpenseController::class, 'index'])->name('expenses.index');
                Route::post('expenses', [CompanyExpenseController::class, 'store'])->name('expenses.store');
            });

            Route::middleware('module:accounting')->group(function () {
                Route::get('accounts', [CompanyAccountController::class, 'index'])->name('accounts.index');
                Route::post('accounts', [CompanyAccountController::class, 'store'])->name('accounts.store');
                Route::get('bank-accounts', [CompanyBankAccountController::class, 'index'])->name('bank-accounts.index');
                Route::post('bank-accounts', [CompanyBankAccountController::class, 'store'])->name('bank-accounts.store');
            });

            Route::middleware('module:payments')->group(function () {
                Route::get('payments', [CompanyErpPaymentController::class, 'index'])->name('payments.index');
                Route::post('payments', [CompanyErpPaymentController::class, 'store'])->name('payments.store');
                Route::get('statements/customers', [CompanyStatementController::class, 'customers'])->name('statements.customers');
                Route::get('statements/suppliers', [CompanyStatementController::class, 'suppliers'])->name('statements.suppliers');
            });

            Route::middleware('module:budgets')->group(function () {
                Route::get('site-budgets', [CompanySiteBudgetController::class, 'index'])->name('site-budgets.index');
                Route::post('site-budgets', [CompanySiteBudgetController::class, 'store'])->name('site-budgets.store');
            });

            Route::middleware('module:reports')->group(function () {
                Route::get('reports', [CompanyReportController::class, 'index'])->name('reports.index');
                Route::get('reports/stock', [CompanyReportController::class, 'stockReport'])->name('reports.stock');
                Route::get('reports/daily-orders', [CompanyReportController::class, 'dailyOrders'])->name('reports.daily-orders');
                Route::get('reports/wastage-return', [CompanyReportController::class, 'wastageAndReturn'])->name('reports.wastage-return');
                Route::get('reports/site-wise', [CompanyReportController::class, 'siteWise'])->name('reports.site-wise');
                Route::get('reports/site-products', [CompanyReportController::class, 'siteProducts'])->name('reports.site-products');
                Route::get('reports/most-ordered', [CompanyReportController::class, 'mostOrderedMaterial'])->name('reports.most-ordered');
                Route::get('reports/supplier-purchase', [CompanyReportController::class, 'supplierPurchase'])->name('reports.supplier-purchase');
                Route::get('reports/customer-wise', [CompanyReportController::class, 'customerWise'])->name('reports.customer-wise');
                Route::get('reports/profit-loss', [CompanyReportController::class, 'profitLoss'])->name('reports.profit-loss');
            });
        });
    });

require __DIR__.'/auth.php';
