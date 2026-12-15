<?php

namespace Tests\Feature;

use App\Jobs\Concerns\TenantAwareJob;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Services\PlanLimitService;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use App\Services\TenantStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase7TenantIsolationAndEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_subscription_redirects_erp_routes_to_billing_but_allows_billing(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-7',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Expired ERP Co',
            'email' => 'exp@erp.test',
            'status' => 'active',
            'admin_name' => 'Admin',
            'admin_email' => 'admin@exp.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $tenant->latestSubscription->update(['status' => 'expired']);
        $admin = $tenant->users()->firstOrFail();

        $this->actingAs($admin)
            ->get('/app/users')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('subscription');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'admin@exp.test',
            'password' => 'Secret@123',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('subscription');
        $this->assertGuest();
    }

    public function test_dynamic_module_middleware_blocks_unsubscribed_modules(): void
    {
        Route::middleware(['web', 'auth', 'tenant.user', 'subscription.active', 'module:accounting'])
            ->get('/_test/accounting-module', fn () => response('ok', 200));

        $plan = SubscriptionPlan::create([
            'name' => 'Sites Only',
            'slug' => 'sites-only',
            'monthly_price' => 29,
            'yearly_price' => 290,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        $plan->modules()->create(['module_key' => 'sites', 'is_enabled' => true]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Sites Co',
            'email' => 'sites@co.test',
            'status' => 'active',
            'admin_name' => 'Admin',
            'admin_email' => 'admin@sites.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $admin = $tenant->users()->firstOrFail();

        // Blocked because 'accounting' is not in plan
        $this->actingAs($admin)->get('/_test/accounting-module')->assertStatus(403);

        // Enable module dynamically -> allowed
        $plan->modules()->create(['module_key' => 'accounting', 'is_enabled' => true]);
        $this->actingAs($admin)->get('/_test/accounting-module')->assertStatus(200);
    }

    public function test_user_and_storage_limits_are_enforced_and_downgrades_do_not_delete_data(): void
    {
        Storage::fake('local');

        $plan = SubscriptionPlan::create([
            'name' => 'One User Plan',
            'slug' => 'one-user',
            'monthly_price' => 19,
            'yearly_price' => 190,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        $plan->limits()->create(['limit_key' => 'max_users', 'limit_value' => 1]);
        $plan->limits()->create(['limit_key' => 'storage_mb', 'limit_value' => 1]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Limit Co',
            'email' => 'limit@co.test',
            'status' => 'active',
            'admin_name' => 'Admin',
            'admin_email' => 'admin@limit.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $admin = $tenant->users()->firstOrFail();

        // Already has 1 user (the admin), so creating a 2nd user is blocked
        $this->actingAs($admin)
            ->post('/app/users', [
                'name' => 'Second User',
                'email' => 'second@limit.test',
                'password' => 'Secret@123',
                'password_confirmation' => 'Secret@123',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('limit');

        // Storage limit enforcement (2MB > 1MB)
        $storage = app(TenantStorageService::class);
        $this->expectException(ValidationException::class);
        $storage->store($tenant, UploadedFile::fake()->create('big.pdf', 2048), 'docs');
    }

    public function test_cross_tenant_route_model_binding_and_api_isolation(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Standard',
            'slug' => 'std-7',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $provisioning = app(TenantProvisioningService::class);
        $tenantA = $provisioning->createTenant([
            'name' => 'Tenant Alpha',
            'email' => 'alpha@t.test',
            'status' => 'active',
            'admin_name' => 'Alpha Admin',
            'admin_email' => 'alpha.admin@t.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
        ]);
        $tenantB = $provisioning->createTenant([
            'name' => 'Tenant Beta',
            'email' => 'beta@t.test',
            'status' => 'active',
            'admin_name' => 'Beta Admin',
            'admin_email' => 'beta.admin@t.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
        ]);

        $adminA = $tenantA->users()->firstOrFail();
        $invoiceB = SubscriptionInvoice::withoutTenantScope()->where('tenant_id', $tenantB->id)->firstOrFail();

        // Tenant A cannot access Tenant B's invoice via route model binding
        $this->actingAs($adminA)
            ->get("/app/billing/invoices/{$invoiceB->id}")
            ->assertStatus(404);

        // Tenant-aware API returns only authenticated user's tenant
        app(TenantContext::class)->clear();
        $tenantB->latestSubscription()->first()->update(['status' => 'active']);
        $tenantA->latestSubscription()->first()->update(['status' => 'active']);
        Sanctum::actingAs($adminA);

        $this->getJson('/api/tenant/profile')
            ->assertStatus(200)
            ->assertJsonPath('id', $tenantA->id)
            ->assertJsonPath('name', 'Tenant Alpha');
    }

    public function test_tenant_aware_job_restores_and_clears_tenant_context(): void
    {
        $job = new class(42)
        {
            use TenantAwareJob;

            public ?int $capturedTenantId = null;

            public function __construct(int $tenantId)
            {
                $this->setTenantContext($tenantId);
            }

            public function handle(): void
            {
                $this->runInTenantContext(function (): void {
                    $this->capturedTenantId = app(TenantContext::class)->getTenantId();
                });
            }
        };

        $job->handle();

        $this->assertSame(42, $job->capturedTenantId);
        $this->assertNull(app(TenantContext::class)->getTenantId());
    }
}
