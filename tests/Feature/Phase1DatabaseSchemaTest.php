<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\PlanLimit;
use App\Models\PlanModule;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase1DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_saas_foundation_tables_exist(): void
    {
        $expectedTables = [
            'tenants',
            'tenant_settings',
            'subscription_plans',
            'plan_modules',
            'plan_limits',
            'subscriptions',
            'subscription_invoices',
            'subscription_payments',
            'subscription_histories',
            'roles',
            'permissions',
            'role_permissions',
            'user_roles',
            'audit_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', [
            'tenant_id',
            'is_super_admin',
            'phone',
            'avatar_path',
            'status',
            'last_login_at',
            'deleted_at',
        ]));
    }

    public function test_tenant_isolation_global_scope_and_auto_assignment(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Alpha Builders',
            'slug' => 'alpha-builders',
            'code' => 'COMP-0001',
            'email' => 'alpha@example.com',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Beta Construction',
            'slug' => 'beta-construction',
            'code' => 'COMP-0002',
            'email' => 'beta@example.com',
            'status' => 'active',
        ]);

        $this->assertNotEmpty($tenantA->uuid);

        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'monthly_price' => 49.00,
            'yearly_price' => 490.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'sites', 'is_enabled' => true]);
        PlanLimit::create(['plan_id' => $plan->id, 'limit_key' => 'max_users', 'limit_value' => 10]);

        $this->assertTrue($plan->hasModule('sites'));
        $this->assertSame(10, $plan->getLimit('max_users'));

        $context = app(TenantContext::class);

        // Create records under Tenant A context
        $context->setTenant($tenantA);
        $subA = Subscription::create([
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
            'status' => 'trial',
            'amount' => 0,
        ]);
        TenantSetting::create(['group' => 'general', 'key' => 'timezone', 'value' => 'Asia/Kolkata']);

        // Create records under Tenant B context
        $context->setTenant($tenantB);
        $subB = Subscription::create([
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'amount' => 49.00,
        ]);

        // Tenant B context must only see Tenant B's subscription
        $this->assertSame($tenantA->id, $subA->tenant_id);
        $this->assertSame($tenantB->id, $subB->tenant_id);
        $this->assertCount(1, Subscription::all());
        $this->assertSame($subB->id, Subscription::first()->id);
        $this->assertCount(0, TenantSetting::all());

        // Switching back to Tenant A sees only Tenant A
        $context->setTenant($tenantA);
        $this->assertCount(1, Subscription::all());
        $this->assertSame($subA->id, Subscription::first()->id);
        $this->assertCount(1, TenantSetting::all());

        // Platform bypass sees both
        $allCount = $context->withoutTenant(fn () => Subscription::count());
        $this->assertSame(2, $allCount);

        $context->clear();
    }

    public function test_billing_rbac_and_audit_relationships(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apex Infra',
            'slug' => 'apex-infra',
            'code' => 'COMP-0003',
            'email' => 'apex@example.com',
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'monthly_price' => 99.00,
            'yearly_price' => 990.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'amount' => 99.00,
        ]);

        $invoice = SubscriptionInvoice::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-2026-00001',
            'subtotal' => 99.00,
            'total_amount' => 99.00,
            'status' => 'paid',
        ]);

        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_id' => $invoice->id,
            'payment_reference' => 'PAY-2026-00001',
            'receipt_number' => 'RCPT-2026-00001',
            'amount' => 99.00,
            'status' => 'approved',
        ]);

        SubscriptionHistory::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'to_plan_id' => $plan->id,
            'action' => 'activated',
            'to_status' => 'active',
        ]);

        $permission = Permission::create([
            'module' => 'sites',
            'action' => 'view',
            'name' => 'View Sites',
            'slug' => 'sites.view',
            'scope' => 'tenant',
        ]);

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Site Manager',
            'slug' => 'site-manager',
        ]);
        $role->permissions()->attach($permission->id, ['created_at' => now()]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);

        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'event' => 'created',
            'auditable_type' => Subscription::class,
            'auditable_id' => $subscription->id,
        ]);

        $this->assertTrue($user->hasRole('site-manager'));
        $this->assertTrue($user->hasPermission('sites.view'));
        $this->assertFalse($user->isSuperAdmin());
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue($superAdmin->hasPermission('anything.at.all'));
        $this->assertSame($payment->invoice->id, $invoice->id);
        $this->assertCount(1, $subscription->histories);
        $this->assertCount(1, $tenant->auditLogs);
    }
}
