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
use App\Http\Controllers\Company\MaterialController as CompanyMaterialController;
use App\Http\Controllers\Company\OrderController as CompanyOrderController;
use App\Http\Controllers\Company\OrderReturnController as CompanyOrderReturnController;
use App\Http\Controllers\Company\ProductController as CompanyProductController;
use App\Http\Controllers\Company\ProfileController as CompanyProfileController;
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

            Route::get('/profile', [CompanyProfileController::class, 'edit'])
                ->name('profile.edit');
            Route::put('/profile', [CompanyProfileController::class, 'update'])
                ->name('profile.update');

            Route::get('/settings', [CompanySettingsController::class, 'index'])
                ->middleware('permission:settings.view')
                ->name('settings.index');
            Route::put('/settings', [CompanySettingsController::class, 'update'])
                ->middleware('permission:settings.edit')
                ->name('settings.update');
            Route::post('/settings/currencies', [CompanySettingsController::class, 'enableCurrency'])
                ->middleware('permission:settings.edit')
                ->name('settings.currencies.enable');
            Route::patch('/settings/currencies/{currency}/default', [CompanySettingsController::class, 'setDefaultCurrency'])
                ->middleware('permission:settings.edit')
                ->name('settings.currencies.default');
            Route::patch('/settings/currencies/{currency}/rate', [CompanySettingsController::class, 'updateCurrencyRate'])
                ->middleware('permission:settings.edit')
                ->name('settings.currencies.rate');
            Route::delete('/settings/currencies/{currency}', [CompanySettingsController::class, 'disableCurrency'])
                ->middleware('permission:settings.edit')
                ->name('settings.currencies.disable');

            Route::get('/billing', [CompanyBillingController::class, 'index'])->name('billing.index');
            Route::post('/billing/subscribe', [CompanyBillingController::class, 'subscribe'])->name('billing.subscribe');
            Route::post('/billing/payments', [CompanyBillingController::class, 'storePayment'])->name('billing.payments.store');
            Route::get('/billing/invoices/{invoice}', [CompanyBillingController::class, 'showInvoice'])->name('billing.invoices.show');
            Route::get('/billing/payments/{payment}/receipt', [CompanyBillingController::class, 'showReceipt'])->name('billing.payments.receipt');

            // Company User Management (RBAC enforced)
            Route::get('users', [CompanyUserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
            Route::get('users/create', [CompanyUserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
            Route::post('users', [CompanyUserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
            Route::get('users/{user}', [CompanyUserController::class, 'show'])->middleware('permission:users.view')->name('users.show');
            Route::get('users/{user}/edit', [CompanyUserController::class, 'edit'])->middleware('permission:users.edit')->name('users.edit');
            Route::put('users/{user}', [CompanyUserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
            Route::patch('users/{user}/toggle-status', [CompanyUserController::class, 'toggleStatus'])->middleware('permission:users.edit')->name('users.toggle-status');
            Route::delete('users/{user}', [CompanyUserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');

            // Company Roles & Permissions Management (RBAC enforced)
            Route::get('roles', [CompanyRoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
            Route::get('roles/create', [CompanyRoleController::class, 'create'])->middleware('permission:roles.create')->name('roles.create');
            Route::post('roles', [CompanyRoleController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
            Route::get('roles/{role}', [CompanyRoleController::class, 'show'])->middleware('permission:roles.view')->name('roles.show');
            Route::get('roles/{role}/edit', [CompanyRoleController::class, 'edit'])->middleware('permission:roles.edit')->name('roles.edit');
            Route::put('roles/{role}', [CompanyRoleController::class, 'update'])->middleware('permission:roles.edit')->name('roles.update');
            Route::get('roles/{role}/permissions', [CompanyRoleController::class, 'permissions'])->middleware('permission:roles.assign_permissions')->name('roles.permissions');
            Route::put('roles/{role}/permissions', [CompanyRoleController::class, 'syncPermissions'])->middleware('permission:roles.assign_permissions')->name('roles.permissions.sync');
            Route::put('roles/{role}/users', [CompanyRoleController::class, 'syncUsers'])->middleware('permission:roles.edit')->name('roles.users.sync');
            Route::post('roles/{role}/duplicate', [CompanyRoleController::class, 'duplicate'])->middleware('permission:roles.create')->name('roles.duplicate');
            Route::patch('roles/{role}/toggle-status', [CompanyRoleController::class, 'toggleStatus'])->middleware('permission:roles.edit')->name('roles.toggle-status');
            Route::delete('roles/{role}', [CompanyRoleController::class, 'destroy'])->middleware('permission:roles.delete')->name('roles.destroy');

            Route::middleware('module:sites')->group(function () {
                Route::get('sites', [CompanySiteController::class, 'index'])->middleware('permission:sites.view')->name('sites.index');
                Route::get('sites/create', [CompanySiteController::class, 'create'])->middleware('permission:sites.create')->name('sites.create');
                Route::post('sites', [CompanySiteController::class, 'store'])->middleware('permission:sites.create')->name('sites.store');
                Route::get('sites/{site}', [CompanySiteController::class, 'show'])->middleware('permission:sites.view')->name('sites.show');
                Route::get('sites/{site}/edit', [CompanySiteController::class, 'edit'])->middleware('permission:sites.edit')->name('sites.edit');
                Route::put('sites/{site}', [CompanySiteController::class, 'update'])->middleware('permission:sites.edit')->name('sites.update');
                Route::delete('sites/{site}', [CompanySiteController::class, 'destroy'])->middleware('permission:sites.delete')->name('sites.destroy');
            });

            Route::middleware('module:customers')->group(function () {
                Route::get('customers', [CompanyCustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
                Route::get('customers/create', [CompanyCustomerController::class, 'create'])->middleware('permission:customers.create')->name('customers.create');
                Route::post('customers', [CompanyCustomerController::class, 'store'])->middleware('permission:customers.create')->name('customers.store');
                Route::get('customers/{customer}', [CompanyCustomerController::class, 'show'])->middleware('permission:customers.view')->name('customers.show');
                Route::get('customers/{customer}/edit', [CompanyCustomerController::class, 'edit'])->middleware('permission:customers.edit')->name('customers.edit');
                Route::put('customers/{customer}', [CompanyCustomerController::class, 'update'])->middleware('permission:customers.edit')->name('customers.update');
                Route::patch('customers/{customer}/toggle-status', [CompanyCustomerController::class, 'toggleStatus'])->middleware('permission:customers.edit')->name('customers.toggle-status');
                Route::delete('customers/{customer}', [CompanyCustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('customers.destroy');
            });

            Route::middleware('module:suppliers')->group(function () {
                Route::get('suppliers', [CompanySupplierController::class, 'index'])->middleware('permission:suppliers.view')->name('suppliers.index');
                Route::get('suppliers/create', [CompanySupplierController::class, 'create'])->middleware('permission:suppliers.create')->name('suppliers.create');
                Route::post('suppliers', [CompanySupplierController::class, 'store'])->middleware('permission:suppliers.create')->name('suppliers.store');
                Route::get('suppliers/{supplier}', [CompanySupplierController::class, 'show'])->middleware('permission:suppliers.view')->name('suppliers.show');
                Route::get('suppliers/{supplier}/edit', [CompanySupplierController::class, 'edit'])->middleware('permission:suppliers.edit')->name('suppliers.edit');
                Route::put('suppliers/{supplier}', [CompanySupplierController::class, 'update'])->middleware('permission:suppliers.edit')->name('suppliers.update');
                Route::patch('suppliers/{supplier}/toggle-status', [CompanySupplierController::class, 'toggleStatus'])->middleware('permission:suppliers.edit')->name('suppliers.toggle-status');
                Route::delete('suppliers/{supplier}', [CompanySupplierController::class, 'destroy'])->middleware('permission:suppliers.delete')->name('suppliers.destroy');
            });

            Route::middleware('module:products')->group(function () {
                Route::get('categories', [CompanyCategoryController::class, 'index'])->middleware('permission:categories.view')->name('categories.index');
                Route::post('categories', [CompanyCategoryController::class, 'store'])->middleware('permission:categories.create')->name('categories.store');
                Route::get('categories/{category}/edit', [CompanyCategoryController::class, 'edit'])->middleware('permission:categories.edit')->name('categories.edit');
                Route::put('categories/{category}', [CompanyCategoryController::class, 'update'])->middleware('permission:categories.edit')->name('categories.update');
                Route::patch('categories/{category}/toggle-status', [CompanyCategoryController::class, 'toggleStatus'])->middleware('permission:categories.edit')->name('categories.toggle-status');
                Route::delete('categories/{category}', [CompanyCategoryController::class, 'destroy'])->middleware('permission:categories.delete')->name('categories.destroy');

                Route::get('units', [CompanyUnitController::class, 'index'])->middleware('permission:units.view')->name('units.index');
                Route::post('units', [CompanyUnitController::class, 'store'])->middleware('permission:units.create')->name('units.store');
                Route::get('units/{unit}/edit', [CompanyUnitController::class, 'edit'])->middleware('permission:units.edit')->name('units.edit');
                Route::put('units/{unit}', [CompanyUnitController::class, 'update'])->middleware('permission:units.edit')->name('units.update');
                Route::patch('units/{unit}/toggle-status', [CompanyUnitController::class, 'toggleStatus'])->middleware('permission:units.edit')->name('units.toggle-status');
                Route::delete('units/{unit}', [CompanyUnitController::class, 'destroy'])->middleware('permission:units.delete')->name('units.destroy');

                Route::get('products', [CompanyProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
                Route::get('products/create', [CompanyProductController::class, 'create'])->middleware('permission:products.create')->name('products.create');
                Route::post('products', [CompanyProductController::class, 'store'])->middleware('permission:products.create')->name('products.store');
                Route::get('products/{product}/edit', [CompanyProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
                Route::put('products/{product}', [CompanyProductController::class, 'update'])->middleware('permission:products.edit')->name('products.update');
                Route::delete('products/{product}', [CompanyProductController::class, 'destroy'])->middleware('permission:products.delete')->name('products.destroy');
                Route::delete('products/{product}/images/{image}', [CompanyProductController::class, 'destroyImage'])->middleware('permission:products.edit')->name('products.images.destroy');

                Route::get('materials', [CompanyMaterialController::class, 'index'])->middleware('permission:materials.view')->name('materials.index');
                Route::get('materials/create', [CompanyMaterialController::class, 'create'])->middleware('permission:materials.create')->name('materials.create');
                Route::post('materials', [CompanyMaterialController::class, 'store'])->middleware('permission:materials.create')->name('materials.store');
                Route::get('materials/{material}/edit', [CompanyMaterialController::class, 'edit'])->middleware('permission:materials.edit')->name('materials.edit');
                Route::put('materials/{material}', [CompanyMaterialController::class, 'update'])->middleware('permission:materials.edit')->name('materials.update');
                Route::delete('materials/{material}', [CompanyMaterialController::class, 'destroy'])->middleware('permission:materials.delete')->name('materials.destroy');
            });

            Route::middleware('module:warehouses')->group(function () {
                Route::get('warehouses', [CompanyWarehouseController::class, 'index'])->middleware('permission:warehouses.view')->name('warehouses.index');
                Route::post('warehouses', [CompanyWarehouseController::class, 'store'])->middleware('permission:warehouses.create')->name('warehouses.store');
                Route::delete('warehouses/{warehouse}', [CompanyWarehouseController::class, 'destroy'])->middleware('permission:warehouses.delete')->name('warehouses.destroy');
            });

            Route::middleware('module:inventory')->group(function () {
                Route::get('warehouse-transfers', [CompanyWarehouseTransferController::class, 'index'])->middleware('permission:inventory.view')->name('warehouse-transfers.index');
                Route::post('warehouse-transfers', [CompanyWarehouseTransferController::class, 'store'])->middleware('permission:inventory.edit')->name('warehouse-transfers.store');
            });

            Route::middleware('module:purchases')->group(function () {
                Route::get('purchases', [CompanyPurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('purchases.index');
                Route::post('purchases', [CompanyPurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('purchases.store');
                Route::get('purchase-returns', [CompanyPurchaseReturnController::class, 'index'])->middleware('permission:purchases.view')->name('purchase-returns.index');
                Route::post('purchase-returns', [CompanyPurchaseReturnController::class, 'store'])->middleware('permission:purchases.create')->name('purchase-returns.store');
            });

            Route::middleware('module:sales')->group(function () {
                Route::get('sales', [CompanySaleController::class, 'index'])->middleware('permission:sales.view')->name('sales.index');
                Route::post('sales', [CompanySaleController::class, 'store'])->middleware('permission:sales.create')->name('sales.store');
                Route::get('sale-returns', [CompanySaleReturnController::class, 'index'])->middleware('permission:sales.view')->name('sale-returns.index');
                Route::post('sale-returns', [CompanySaleReturnController::class, 'store'])->middleware('permission:sales.create')->name('sale-returns.store');

                Route::get('orders', [CompanyOrderController::class, 'index'])->middleware('permission:orders.view')->name('orders.index');
                Route::post('orders', [CompanyOrderController::class, 'store'])->middleware('permission:orders.create')->name('orders.store');
                Route::post('orders/{order}/approve', [CompanyOrderController::class, 'approve'])->middleware('permission:orders.approve')->name('orders.approve');
                Route::post('orders/{order}/deliver', [CompanyOrderController::class, 'deliver'])->middleware('permission:orders.approve')->name('orders.deliver');
                Route::post('orders/{order}/complete', [CompanyOrderController::class, 'complete'])->middleware('permission:orders.approve')->name('orders.complete');
                Route::post('orders/{order}/reject', [CompanyOrderController::class, 'reject'])->middleware('permission:orders.reject')->name('orders.reject');

                Route::get('lpos', [CompanyOrderController::class, 'index'])->middleware('permission:orders.view')->name('lpos.index');

                Route::get('invoices', [CompanySalesInvoiceController::class, 'index'])->middleware('permission:invoices.view')->name('invoices.index');
                Route::post('invoices', [CompanySalesInvoiceController::class, 'store'])->middleware('permission:invoices.create')->name('invoices.store');
                Route::post('invoices/{invoice}/confirm', [CompanySalesInvoiceController::class, 'confirm'])->middleware('permission:invoices.approve')->name('invoices.confirm');

                Route::get('returns', [CompanyOrderReturnController::class, 'index'])->middleware('permission:sales.view')->name('returns.index');
                Route::post('returns', [CompanyOrderReturnController::class, 'store'])->middleware('permission:sales.create')->name('returns.store');
                Route::post('returns/{orderReturn}/approve', [CompanyOrderReturnController::class, 'approve'])->middleware('permission:orders.approve')->name('returns.approve');
            });

            Route::middleware('module:wastage')->group(function () {
                Route::get('wastage', [CompanyWastageController::class, 'index'])->middleware('permission:wastage.view')->name('wastage.index');
                Route::post('wastage', [CompanyWastageController::class, 'store'])->middleware('permission:wastage.create')->name('wastage.store');
            });

            Route::middleware('module:expenses')->group(function () {
                Route::get('expenses', [CompanyExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expenses.index');
                Route::post('expenses', [CompanyExpenseController::class, 'store'])->middleware('permission:expenses.create')->name('expenses.store');
            });

            Route::middleware('module:accounting')->group(function () {
                Route::get('accounts', [CompanyAccountController::class, 'index'])->middleware('permission:accounts.view')->name('accounts.index');
                Route::post('accounts', [CompanyAccountController::class, 'store'])->middleware('permission:accounts.create')->name('accounts.store');
                Route::get('bank-accounts', [CompanyBankAccountController::class, 'index'])->middleware('permission:accounts.view')->name('bank-accounts.index');
                Route::post('bank-accounts', [CompanyBankAccountController::class, 'store'])->middleware('permission:accounts.create')->name('bank-accounts.store');
            });

            Route::middleware('module:payments')->group(function () {
                Route::get('payments', [CompanyErpPaymentController::class, 'index'])->middleware('permission:payments.view')->name('payments.index');
                Route::post('payments', [CompanyErpPaymentController::class, 'store'])->middleware('permission:payments.create')->name('payments.store');
                Route::get('statements/customers', [CompanyStatementController::class, 'customers'])->middleware('permission:payments.view')->name('statements.customers');
                Route::get('statements/suppliers', [CompanyStatementController::class, 'suppliers'])->middleware('permission:payments.view')->name('statements.suppliers');
            });

            Route::middleware('module:budgets')->group(function () {
                Route::get('site-budgets', [CompanySiteBudgetController::class, 'index'])->middleware('permission:site_budgets.view')->name('site-budgets.index');
                Route::post('site-budgets', [CompanySiteBudgetController::class, 'store'])->middleware('permission:site_budgets.create')->name('site-budgets.store');
            });

            Route::middleware('module:reports')->group(function () {
                Route::get('reports', [CompanyReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
                Route::get('reports/stock', [CompanyReportController::class, 'stockReport'])->middleware('permission:reports.view')->name('reports.stock');
                Route::get('reports/daily-orders', [CompanyReportController::class, 'dailyOrders'])->middleware('permission:reports.view')->name('reports.daily-orders');
                Route::get('reports/wastage-return', [CompanyReportController::class, 'wastageAndReturn'])->middleware('permission:reports.view')->name('reports.wastage-return');
                Route::get('reports/site-wise', [CompanyReportController::class, 'siteWise'])->middleware('permission:reports.view')->name('reports.site-wise');
                Route::get('reports/site-products', [CompanyReportController::class, 'siteProducts'])->middleware('permission:reports.view')->name('reports.site-products');
                Route::get('reports/most-ordered', [CompanyReportController::class, 'mostOrderedMaterial'])->middleware('permission:reports.view')->name('reports.most-ordered');
                Route::get('reports/supplier-purchase', [CompanyReportController::class, 'supplierPurchase'])->middleware('permission:reports.view')->name('reports.supplier-purchase');
                Route::get('reports/customer-wise', [CompanyReportController::class, 'customerWise'])->middleware('permission:reports.view')->name('reports.customer-wise');
                Route::get('reports/profit-loss', [CompanyReportController::class, 'profitLoss'])->middleware('permission:reports.view')->name('reports.profit-loss');
            });
        });
    });

require __DIR__.'/auth.php';
