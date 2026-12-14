<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Customer;
use App\Models\PlanLimit;
use App\Models\PlanModule;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SaasSetupSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin
        User::query()->firstOrCreate(
            ['email' => 'superadmin@constructionerp.test'],
            [
                'tenant_id' => null,
                'is_super_admin' => true,
                'name' => 'SaaS Super Admin',
                'password' => Hash::make('Password@123'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // 2. Dynamic Subscription Plans
        $starter = SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'description' => 'Essential tools for small contractors.',
                'monthly_price' => 49.00,
                'yearly_price' => 490.00,
                'currency' => 'USD',
                'trial_days' => 14,
                'features' => ['Up to 5 users', 'Up to 3 sites', 'Email support'],
                'is_active' => true,
                'is_featured' => false,
                'display_order' => 1,
            ]
        );

        $starterLimits = ['max_users' => 5, 'max_sites' => 3, 'storage_mb' => 1024];
        foreach ($starterLimits as $key => $val) {
            PlanLimit::query()->firstOrCreate(['plan_id' => $starter->id, 'limit_key' => $key], ['limit_value' => $val]);
        }
        foreach (['sites', 'customers', 'suppliers', 'products', 'warehouses', 'inventory', 'purchases', 'sales'] as $mod) {
            PlanModule::query()->firstOrCreate(['plan_id' => $starter->id, 'module_key' => $mod], ['is_enabled' => true]);
        }

        $enterprise = SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'enterprise'],
            [
                'name' => 'Enterprise',
                'description' => 'Complete Construction ERP suite for growing companies.',
                'monthly_price' => 149.00,
                'yearly_price' => 1490.00,
                'currency' => 'USD',
                'trial_days' => 14,
                'features' => ['Unlimited users', 'Unlimited sites', 'All ERP & accounting modules', 'Priority support'],
                'is_active' => true,
                'is_featured' => true,
                'display_order' => 2,
            ]
        );

        $enterpriseLimits = ['max_users' => -1, 'max_sites' => -1, 'storage_mb' => -1];
        foreach ($enterpriseLimits as $key => $val) {
            PlanLimit::query()->firstOrCreate(['plan_id' => $enterprise->id, 'limit_key' => $key], ['limit_value' => $val]);
        }
        foreach (array_keys(config('saas.modules', [])) as $mod) {
            PlanModule::query()->firstOrCreate(['plan_id' => $enterprise->id, 'module_key' => $mod], ['is_enabled' => true]);
        }

        // 3. One Sample Registered Company (Tenant + Company Admin + Trial Subscription)
        $tenant = Tenant::query()->where('email', 'info@apexconstruction.test')->first();
        if (! $tenant) {
            $tenant = app(TenantProvisioningService::class)->createTenant([
                'name' => 'Apex Construction Pvt Ltd',
                'email' => 'info@apexconstruction.test',
                'phone' => '+91 9876543210',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'country' => 'India',
                'status' => 'active',
                'admin_name' => 'Apex Admin',
                'admin_email' => 'admin@apexconstruction.test',
                'admin_password' => 'Password@123',
                'plan_id' => $enterprise->id,
                'billing_cycle' => 'trial',
            ]);
        }

        if (! Site::withoutTenantScope()->where('tenant_id', $tenant->id)->exists()) {
            $admin = $tenant->users()->firstOrFail();
            $context = app(TenantContext::class);
            $context->setTenant($tenant);

            try {
                $site = Site::create([
                    'code' => 'SITE-001',
                    'name' => 'Skyline Residency Tower A',
                    'location' => 'SG Highway, Ahmedabad',
                    'client_name' => 'Skyline Developers',
                    'manager_id' => $admin->id,
                    'estimated_budget' => 2500000.00,
                    'status' => 'active',
                ]);

                $customer = Customer::create([
                    'code' => 'CUST-001',
                    'name' => 'Skyline Developers',
                    'email' => 'accounts@skylinedev.test',
                    'phone' => '+91 9825011223',
                ]);

                $supplier = Supplier::create([
                    'code' => 'SUP-001',
                    'name' => 'Ultratech Cement Distributors',
                    'email' => 'sales@ultratechdist.test',
                    'phone' => '+91 9825099887',
                ]);

                $cat = Category::create(['name' => 'Cement & Concrete', 'slug' => 'cement-concrete', 'is_active' => true]);
                $unit = Unit::create(['name' => 'Bags (50kg)', 'short_name' => 'bag', 'is_active' => true]);

                $product = Product::create([
                    'sku' => 'CEM-OPC53',
                    'name' => 'OPC 53 Grade Cement',
                    'category_id' => $cat->id,
                    'unit_id' => $unit->id,
                    'purchase_price' => 360.00,
                    'selling_price' => 410.00,
                    'reorder_level' => 50,
                    'is_active' => true,
                ]);

                $warehouse = Warehouse::create([
                    'code' => 'WH-MAIN',
                    'name' => 'Central Material Yard',
                    'site_id' => $site->id,
                    'location' => 'Gota, Ahmedabad',
                    'is_active' => true,
                ]);

                Account::create(['code' => 'ACC-501', 'name' => 'Site Material Expense', 'type' => 'expense', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true]);
                BankAccount::create(['bank_name' => 'HDFC Bank', 'account_name' => 'Apex Ops A/C', 'account_number' => '50200012345678', 'opening_balance' => 500000, 'current_balance' => 500000, 'is_active' => true]);
                SiteBudget::create(['site_id' => $site->id, 'cost_head' => 'Cement & Steel', 'allocated_amount' => 500000, 'spent_amount' => 0]);

                $ledger = app(ErpLedgerService::class);
                $ledger->recordPurchase($tenant->id, [
                    'reference_no' => 'PO-2026-001',
                    'supplier_id' => $supplier->id,
                    'warehouse_id' => $warehouse->id,
                    'site_id' => $site->id,
                    'product_id' => $product->id,
                    'quantity' => 200,
                    'unit_price' => 360.00,
                    'purchase_date' => date('Y-m-d'),
                ], $admin->id);

                $ledger->recordSale($tenant->id, [
                    'reference_no' => 'SAL-2026-001',
                    'customer_id' => $customer->id,
                    'warehouse_id' => $warehouse->id,
                    'site_id' => $site->id,
                    'product_id' => $product->id,
                    'quantity' => 40,
                    'unit_price' => 410.00,
                    'sale_date' => date('Y-m-d'),
                ], $admin->id);
            } finally {
                $context->clear();
            }
        }
    }
}
