<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\PartyLedgerEntry;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\User;
use App\Observers\PartyBalanceObserver;
use App\Policies\CompanyPolicy;
use App\Policies\TenantUserPolicy;
use App\Services\CompanyContext;
use App\Services\DomainContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext());
        $this->app->scoped(CompanyContext::class, fn () => new CompanyContext());
        $this->app->scoped(DomainContext::class, fn () => new DomainContext());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, TenantUserPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);

        foreach ([
            Customer::class, Supplier::class, Order::class, SalesInvoice::class, Purchase::class,
            PurchaseReturn::class, FinancePayment::class, ErpPayment::class, PartyLedgerEntry::class,
        ] as $model) {
            $model::observe(PartyBalanceObserver::class);
        }
    }
}
