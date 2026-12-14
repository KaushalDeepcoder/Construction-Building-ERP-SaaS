<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3SuperAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);
    }

    public function test_non_super_admin_cannot_access_super_admin_modules(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Co',
            'slug' => 'test-co',
            'code' => 'COMP-2001',
            'email' => 'test@example.com',
            'status' => 'active',
        ]);

        $companyUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        $this->actingAs($companyUser)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/tenants')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/plans')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/subscriptions')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/payments')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/invoices')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/reports')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($companyUser)->get('/admin/support')->assertStatus(403);
    }

    public function test_super_admin_tenant_crud_and_status_management(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post('/admin/tenants', [
            'name' => 'Horizon Builders',
            'email' => 'info@horizon.test',
            'phone' => '9876543210',
            'status' => 'active',
            'admin_name' => 'Horizon Admin',
            'admin_email' => 'admin@horizon.test',
            'admin_password' => 'Password@123',
        ]);

        $tenant = Tenant::where('email', 'info@horizon.test')->firstOrFail();
        $response->assertRedirect(route('admin.tenants.show', $tenant));
        $this->assertDatabaseHas('users', [
            'tenant_id' => $tenant->id,
            'email' => 'admin@horizon.test',
        ]);

        $this->patch("/admin/tenants/{$tenant->id}/status", [
            'status' => 'suspended',
            'suspension_reason' => 'Overdue invoice',
        ])->assertRedirect();

        $this->assertSame('suspended', $tenant->fresh()->status);

        $this->get('/admin/tenants?search=Horizon')->assertStatus(200)->assertSee('Horizon Builders');
    }

    public function test_super_admin_plan_crud_and_safe_deletion(): void
    {
        $this->actingAs($this->superAdmin);

        $this->post('/admin/plans', [
            'name' => 'Enterprise',
            'currency' => 'USD',
            'monthly_price' => 199.00,
            'yearly_price' => 1990.00,
            'trial_days' => 14,
            'display_order' => 1,
            'max_users' => 50,
            'max_sites' => 25,
            'storage_mb' => 10240,
            'modules' => ['sites', 'inventory', 'accounting'],
            'is_active' => 1,
        ])->assertRedirect(route('admin.plans.index'));

        $plan = SubscriptionPlan::where('name', 'Enterprise')->firstOrFail();
        $this->assertTrue($plan->hasModule('sites'));
        $this->assertSame(50, $plan->getLimit('max_users'));

        $tenant = Tenant::create([
            'name' => 'BuildCorp',
            'slug' => 'buildcorp',
            'code' => 'COMP-2002',
            'email' => 'build@corp.test',
            'status' => 'active',
        ]);

        // Assign subscription -> prevents deleting plan
        $this->post('/admin/subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'pending_payment',
        ])->assertRedirect();

        $this->delete("/admin/plans/{$plan->id}")->assertSessionHasErrors('plan');
        $this->assertNotNull(SubscriptionPlan::find($plan->id));
    }

    public function test_payment_approval_activates_subscription_and_pays_invoice(): void
    {
        $this->actingAs($this->superAdmin);

        $tenant = Tenant::create([
            'name' => 'Metro Infra',
            'slug' => 'metro-infra',
            'code' => 'COMP-2003',
            'email' => 'metro@infra.test',
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Standard',
            'slug' => 'standard',
            'monthly_price' => 79.00,
            'yearly_price' => 790.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'pending_payment',
            'amount' => 79.00,
        ]);

        $invoice = SubscriptionInvoice::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-2026-99999',
            'subtotal' => 79.00,
            'total_amount' => 79.00,
            'status' => 'unpaid',
        ]);

        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_id' => $invoice->id,
            'payment_reference' => 'PAY-2026-99999',
            'amount' => 79.00,
            'status' => 'pending',
        ]);

        $this->post("/admin/payments/{$payment->id}/approve")->assertRedirect();

        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->receipt_number);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_reports_settings_and_support_modules(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get('/admin/dashboard')->assertStatus(200);
        $this->get('/admin/reports')->assertStatus(200);
        $this->get('/admin/invoices')->assertStatus(200);

        $this->put('/admin/settings', [
            'platform_name' => 'BuildPro SaaS',
            'support_email' => 'help@buildpro.test',
            'default_currency' => 'USD',
            'invoice_prefix' => 'BPINV',
            'tax_rate' => 18,
            'default_trial_days' => 14,
        ])->assertRedirect();

        $this->assertSame('BuildPro SaaS', PlatformSetting::getValue('general', 'platform_name'));

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-0001',
            'subject' => 'Need GST invoice',
            'priority' => 'high',
            'status' => 'open',
            'message' => 'Please share GST invoice copy.',
        ]);

        $this->put("/admin/support/{$ticket->id}", [
            'status' => 'resolved',
            'admin_reply' => 'Uploaded in your billing section.',
        ])->assertRedirect();

        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertSame('Uploaded in your billing section.', $ticket->fresh()->admin_reply);
    }
}
