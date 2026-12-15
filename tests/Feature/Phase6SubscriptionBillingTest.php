<?php

namespace Tests\Feature;

use App\Jobs\ProcessSubscriptionExpiryJob;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase6SubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_manual_payment_invoice_receipt_and_activation_flow(): void
    {
        Storage::fake('local');

        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Pro Monthly',
            'slug' => 'pro-monthly',
            'monthly_price' => 99.00,
            'yearly_price' => 990.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Billing Corp',
            'email' => 'billing@corp.test',
            'status' => 'active',
            'admin_name' => 'Billing Admin',
            'admin_email' => 'admin@billing.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
        ]);

        $companyAdmin = $tenant->users()->firstOrFail();
        $subscription = $tenant->latestSubscription;
        $invoice = SubscriptionInvoice::withoutTenantScope()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->assertSame('pending_payment', $subscription->status);
        $this->assertSame('unpaid', $invoice->status);

        // Company user with pending_payment cannot access billing/ERP until Super Admin activates
        $this->actingAs($companyAdmin)
            ->get('/app/billing')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('subscription');
        $this->assertGuest();

        // Super Admin marks invoice paid, activating the subscription and generating receipt
        $this->actingAs($superAdmin)
            ->post("/admin/invoices/{$invoice->id}/mark-paid")
            ->assertRedirect();

        $payment = SubscriptionPayment::withoutTenantScope()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('approved', $payment->status);
        $this->assertNotNull($payment->receipt_number);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);

        // Company can view invoice and receipt
        $this->actingAs($companyAdmin)->get("/app/billing/invoices/{$invoice->id}")->assertStatus(200);
        $this->actingAs($companyAdmin)->get("/app/billing/payments/{$payment->id}/receipt")->assertStatus(200);
    }

    public function test_upgrade_and_downgrade_do_not_delete_data_and_log_history(): void
    {
        $starter = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-6',
            'monthly_price' => 49.00,
            'yearly_price' => 490.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $enterprise = SubscriptionPlan::create([
            'name' => 'Enterprise',
            'slug' => 'enterprise-6',
            'monthly_price' => 199.00,
            'yearly_price' => 1990.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Switch Co',
            'email' => 'switch@co.test',
            'status' => 'active',
            'admin_name' => 'Switch Admin',
            'admin_email' => 'admin@switch.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $starter->id,
            'billing_cycle' => 'trial',
        ]);

        $admin = $tenant->users()->firstOrFail();
        $superAdmin = User::create([
            'is_super_admin' => true,
            'name' => 'SA Switch',
            'email' => 'sa-switch@erp.test',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);
        $sub = $tenant->latestSubscription->fresh();
        $this->actingAs($superAdmin);

        // Upgrade Starter -> Enterprise
        $this->post(route('admin.subscriptions.change-plan', $sub), [
            'plan_id' => $enterprise->id,
            'billing_cycle' => 'monthly',
        ])->assertRedirect();

        $sub = $sub->fresh();
        $this->assertSame($enterprise->id, $sub->plan_id);
        $this->assertDatabaseHas('subscription_histories', [
            'subscription_id' => $sub->id,
            'action' => 'upgraded',
        ]);

        // Downgrade Enterprise -> Starter (retains tenant & user data)
        $this->post(route('admin.subscriptions.change-plan', $sub), [
            'plan_id' => $starter->id,
            'billing_cycle' => 'monthly',
        ])->assertRedirect();

        $this->assertSame($starter->id, $sub->fresh()->plan_id);
        $this->assertDatabaseHas('subscription_histories', [
            'subscription_id' => $sub->id,
            'action' => 'downgraded',
        ]);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_scheduled_expiry_job_expires_due_subscriptions_and_retains_billing_access(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Trial Plan',
            'slug' => 'trial-plan',
            'monthly_price' => 59.00,
            'yearly_price' => 590.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Expiry Co',
            'email' => 'expiry@co.test',
            'status' => 'active',
            'admin_name' => 'Expiry Admin',
            'admin_email' => 'admin@expiry.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $sub = $tenant->latestSubscription;
        $sub->update(['trial_ends_at' => now()->subDay()]);

        (new ProcessSubscriptionExpiryJob())->handle(app(SubscriptionService::class));

        $this->assertSame('expired', $sub->fresh()->status);

        // Expired tenant is logged out and redirected to login until Super Admin renews
        $admin = $tenant->users()->firstOrFail();
        $this->actingAs($admin)
            ->get('/app/billing')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('subscription');
        $this->assertGuest();
    }
}
