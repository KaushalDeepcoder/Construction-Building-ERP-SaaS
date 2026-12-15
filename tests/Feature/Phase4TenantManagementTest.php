<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_registration_provisions_tenant_admin_roles_and_trial_subscription(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'monthly_price' => 49.00,
            'yearly_price' => 490.00,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $response = $this->post('/register', [
            'company_name' => 'Apex Constructions',
            'company_email' => 'contact@apex.test',
            'company_phone' => '9998887776',
            'admin_name' => 'Rajesh Patel',
            'email' => 'rajesh@apex.test',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $response->assertRedirect(route('company.dashboard'));

        $tenant = Tenant::where('email', 'contact@apex.test')->firstOrFail();
        $this->assertNotEmpty($tenant->uuid);
        $this->assertNotEmpty($tenant->code);
        $this->assertSame('active', $tenant->status);

        $admin = User::where('email', 'rajesh@apex.test')->firstOrFail();
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertTrue($admin->hasRole('company-admin'));
        $this->assertAuthenticatedAs($admin);

        $this->assertSame(1, $tenant->subscriptions()->count());
        $this->assertSame('trial', $tenant->latestSubscription->status);
    }

    public function test_company_admin_can_update_profile_address_logo_and_settings(): void
    {
        Storage::fake('public');

        $plan = \App\Models\SubscriptionPlan::create([
            'name' => 'Vertex Plan',
            'slug' => 'vertex-plan',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'trial_days' => 14,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Vertex Builders',
            'email' => 'info@vertex.test',
            'status' => 'active',
            'admin_name' => 'Vertex Admin',
            'admin_email' => 'admin@vertex.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $admin = $tenant->users()->firstOrFail();
        $this->actingAs($admin);

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->put('/app/settings', [
            'name' => 'Vertex Builders Pvt Ltd',
            'email' => 'support@vertex.test',
            'phone' => '1234567890',
            'tax_number' => 'GSTIN12345',
            'address_line_1' => '100 Ring Road',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'country' => 'India',
            'postal_code' => '380001',
            'logo' => $logo,
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd/m/Y',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $tenant->refresh();
        $this->assertSame('Vertex Builders Pvt Ltd', $tenant->name);
        $this->assertSame('GSTIN12345', $tenant->tax_number);
        $this->assertNotNull($tenant->logo_path);
        Storage::disk('public')->assertExists($tenant->logo_path);
    }

    public function test_tenant_user_management_and_cross_tenant_isolation(): void
    {
        $provisioning = app(TenantProvisioningService::class);

        $plan = SubscriptionPlan::create([
            'name' => 'Test Plan',
            'slug' => 'test-plan-4',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenantA = $provisioning->createTenant([
            'name' => 'Tenant A',
            'email' => 'a@tenant.test',
            'status' => 'active',
            'admin_name' => 'Admin A',
            'admin_email' => 'admin.a@tenant.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $tenantB = $provisioning->createTenant([
            'name' => 'Tenant B',
            'email' => 'b@tenant.test',
            'status' => 'active',
            'admin_name' => 'Admin B',
            'admin_email' => 'admin.b@tenant.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $adminA = $tenantA->users()->firstOrFail();
        $adminB = $tenantB->users()->firstOrFail();
        $roleA = Role::where('tenant_id', $tenantA->id)->where('slug', 'site-manager')->firstOrFail();

        $this->actingAs($adminA);

        // Tenant A can create a user in Tenant A
        $this->post('/app/users', [
            'name' => 'Site Eng A',
            'email' => 'eng.a@tenant.test',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'status' => 'active',
            'role_id' => $roleA->id,
        ])->assertRedirect(route('company.users.index'));

        $engA = User::where('email', 'eng.a@tenant.test')->firstOrFail();
        $this->assertSame($tenantA->id, $engA->tenant_id);
        $this->assertTrue($engA->hasRole('site-manager'));

        // Tenant A CANNOT view, update, or delete Tenant B's user
        $this->get("/app/users/{$adminB->id}/edit")->assertStatus(403);
        $this->put("/app/users/{$adminB->id}", [
            'name' => 'Hacked',
            'email' => $adminB->email,
            'status' => 'inactive',
        ])->assertStatus(403);
        $this->delete("/app/users/{$adminB->id}")->assertStatus(403);

        // Tenant A CANNOT see Tenant B's users on index
        $this->get('/app/users')->assertStatus(200)->assertDontSee($adminB->email);
    }
}
