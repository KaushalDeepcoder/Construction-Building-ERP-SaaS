<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminHighPriorityFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'name' => 'Super Admin',
            'email' => 'sa@test.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
    }

    public function test_tenant_destroy_blocks_deletion_with_active_subscription(): void
    {
        $sa = $this->createSuperAdmin();
        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro-h',
            'monthly_price' => 50,
            'yearly_price' => 500,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Active Co',
            'email' => 'active@co.test',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ], $sa->id);

        $this->actingAs($sa)
            ->delete(route('admin.tenants.destroy', $tenant))
            ->assertSessionHasErrors('tenant');

        $this->assertNull($tenant->fresh()->deleted_at);
    }

    public function test_invoice_mark_paid_creates_approved_payment_and_activates_subscription(): void
    {
        $sa = $this->createSuperAdmin();
        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro-h2',
            'monthly_price' => 100,
            'yearly_price' => 1000,
            'currency' => 'USD',
            'is_active' => true,
        ]);
        $tenant = Tenant::create(['name' => 'PayCo', 'slug' => 'payco', 'code' => 'PC1', 'email' => 'p@co.test', 'status' => 'active']);

        $this->actingAs($sa)->post(route('admin.subscriptions.store'), [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'pending_payment',
        ])->assertRedirect();

        $invoice = SubscriptionInvoice::withoutTenantScope()->firstOrFail();
        $subscription = Subscription::withoutTenantScope()->firstOrFail();

        $this->actingAs($sa)
            ->post(route('admin.invoices.mark-paid', $invoice))
            ->assertRedirect();

        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('active', $subscription->fresh()->status);
        $this->assertDatabaseHas('subscription_payments', [
            'invoice_id' => $invoice->id,
            'status' => 'approved',
        ]);
    }

    public function test_company_user_can_submit_support_ticket_and_super_admin_can_manage_profile(): void
    {
        $sa = $this->createSuperAdmin();
        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Support Co',
            'email' => 'sup@co.test',
            'admin_name' => 'Co Admin',
            'admin_email' => 'coadmin@co.test',
            'admin_password' => 'Secret@123',
        ], $sa->id);

        $coUser = User::where('email', 'coadmin@co.test')->firstOrFail();

        $this->actingAs($coUser)
            ->post(route('company.support.store'), [
                'subject' => 'Need help with billing',
                'priority' => 'high',
                'message' => 'Please check my invoice.',
            ])
            ->assertRedirect(route('company.support.index'));

        $ticket = SupportTicket::firstOrFail();
        $this->assertEquals($tenant->id, $ticket->tenant_id);
        $this->actingAs($coUser)->get(route('company.support.show', $ticket))->assertOk();

        // Super Admin profile edit & update
        $this->actingAs($sa)->get(route('admin.profile.edit'))->assertOk();
        $this->actingAs($sa)->put(route('admin.profile.update'), [
            'name' => 'Updated Super Admin',
            'email' => 'sa@test.com',
            'phone' => '1234567',
        ])->assertRedirect();

        $this->assertEquals('Updated Super Admin', $sa->fresh()->name);
    }
}
