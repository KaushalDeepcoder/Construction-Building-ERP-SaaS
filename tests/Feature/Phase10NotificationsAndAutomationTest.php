<?php

namespace Tests\Feature;

use App\Jobs\CheckTenantAlertsJob;
use App\Jobs\SendSubscriptionExpiryRemindersJob;
use App\Models\Expense;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\InvoiceGeneratedNotification;
use App\Notifications\LowStockAlertNotification;
use App\Notifications\PaymentApprovedNotification;
use App\Notifications\SiteBudgetAlertNotification;
use App\Notifications\SubscriptionExpiringNotification;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase10NotificationsAndAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_notifications_and_expiry_reminders_are_tenant_isolated(): void
    {
        Notification::fake();

        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro-10',
            'monthly_price' => 99,
            'yearly_price' => 990,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $provisioning = app(TenantProvisioningService::class);
        $tenantA = $provisioning->createTenant([
            'name' => 'Notify A',
            'email' => 'a@notify.test',
            'status' => 'active',
            'admin_name' => 'Admin A',
            'admin_email' => 'admin.a@notify.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);
        $tenantB = $provisioning->createTenant([
            'name' => 'Notify B',
            'email' => 'b@notify.test',
            'status' => 'active',
            'admin_name' => 'Admin B',
            'admin_email' => 'admin.b@notify.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $adminA = $tenantA->users()->firstOrFail();
        $adminB = $tenantB->users()->firstOrFail();

        // Monthly subscription generates invoice + InvoiceGeneratedNotification for Tenant A only
        $service = app(SubscriptionService::class);
        $subA = $service->subscribeOrRenew($tenantA, $plan, 'monthly', $adminA);
        $invoiceA = SubscriptionInvoice::withoutTenantScope()->where('subscription_id', $subA->id)->firstOrFail();

        Notification::assertSentTo($adminA, InvoiceGeneratedNotification::class);
        Notification::assertNotSentTo($adminB, InvoiceGeneratedNotification::class);

        // Payment approval sends PaymentApprovedNotification to Tenant A only
        $paymentA = SubscriptionPayment::withoutTenantScope()->create([
            'tenant_id' => $tenantA->id,
            'subscription_id' => $subA->id,
            'invoice_id' => $invoiceA->id,
            'payment_reference' => 'PAY-10-001',
            'amount' => 99,
            'status' => 'pending',
        ]);
        $service->approvePayment($paymentA, $superAdmin);

        Notification::assertSentTo($adminA, PaymentApprovedNotification::class);
        Notification::assertNotSentTo($adminB, PaymentApprovedNotification::class);

        // Expiry reminder sends only to tenant whose subscription expires within 3 days
        $subA->update(['ends_at' => now()->addDays(2)]);
        $tenantB->latestSubscription()->withoutTenantScope()->first()->update(['trial_ends_at' => now()->addDays(10)]);

        (new SendSubscriptionExpiryRemindersJob(3))->handle();

        Notification::assertSentTo($adminA, SubscriptionExpiringNotification::class);
        Notification::assertNotSentTo($adminB, SubscriptionExpiringNotification::class);
    }

    public function test_tenant_aware_alert_job_sends_low_stock_and_budget_alerts_without_leaking(): void
    {
        Notification::fake();

        $provisioning = app(TenantProvisioningService::class);
        $tenantA = $provisioning->createTenant([
            'name' => 'Alert A',
            'email' => 'a@alert.test',
            'status' => 'active',
            'admin_name' => 'Admin A',
            'admin_email' => 'admin.a@alert.test',
            'admin_password' => 'Secret@123',
        ]);
        $tenantB = $provisioning->createTenant([
            'name' => 'Alert B',
            'email' => 'b@alert.test',
            'status' => 'active',
            'admin_name' => 'Admin B',
            'admin_email' => 'admin.b@alert.test',
            'admin_password' => 'Secret@123',
        ]);

        $adminA = $tenantA->users()->firstOrFail();
        $adminB = $tenantB->users()->firstOrFail();

        $siteA = Site::create(['tenant_id' => $tenantA->id, 'code' => 'S-A', 'name' => 'Site A', 'estimated_budget' => 1000, 'status' => 'active']);
        $whA = Warehouse::create(['tenant_id' => $tenantA->id, 'code' => 'W-A', 'name' => 'Yard A']);
        $prodA = Product::create(['tenant_id' => $tenantA->id, 'sku' => 'SKU-A', 'name' => 'Bricks', 'purchase_price' => 10, 'selling_price' => 15, 'reorder_level' => 50]);

        InventoryStock::create(['tenant_id' => $tenantA->id, 'warehouse_id' => $whA->id, 'product_id' => $prodA->id, 'quantity' => 10]);
        SiteBudget::create(['tenant_id' => $tenantA->id, 'site_id' => $siteA->id, 'cost_head' => 'Labor', 'allocated_amount' => 1000]);
        Expense::create([
            'tenant_id' => $tenantA->id, 'site_id' => $siteA->id, 'category' => 'Labor', 'title' => 'Crew',
            'amount' => 950, 'base_currency_amount' => 950, 'expense_date' => now()->toDateString(), 'payment_method' => 'cash',
        ]);

        (new CheckTenantAlertsJob($tenantA->id))->handle();

        Notification::assertSentTo($adminA, LowStockAlertNotification::class);
        Notification::assertSentTo($adminA, SiteBudgetAlertNotification::class);
        Notification::assertNotSentTo($adminB, LowStockAlertNotification::class);
        Notification::assertNotSentTo($adminB, SiteBudgetAlertNotification::class);
        $this->assertNull(app(TenantContext::class)->getTenantId());
    }
}
