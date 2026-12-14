<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5SubscriptionPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_edit_toggle_and_delete_dynamic_plans(): void
    {
        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin);

        // Create dynamic plan
        $this->post('/admin/plans', [
            'name' => 'Growth Builder',
            'description' => 'For mid-size contractors',
            'currency' => 'USD',
            'monthly_price' => 129.00,
            'yearly_price' => 1290.00,
            'trial_days' => 21,
            'display_order' => 2,
            'max_users' => 25,
            'max_sites' => 10,
            'storage_mb' => -1,
            'modules' => ['sites', 'purchases', 'sales', 'budgets'],
            'features_text' => "Priority support\nSite budget tracking",
            'is_active' => 1,
            'is_featured' => 1,
        ])->assertRedirect(route('admin.plans.index'));

        $plan = SubscriptionPlan::where('name', 'Growth Builder')->firstOrFail();
        $this->assertSame(25, $plan->getLimit('max_users'));
        $this->assertSame(10, $plan->getLimit('max_sites'));
        $this->assertSame(-1, $plan->getLimit('storage_mb'));
        $this->assertTrue($plan->hasModule('budgets'));
        $this->assertFalse($plan->hasModule('accounting'));
        $this->assertSame(['Priority support', 'Site budget tracking'], $plan->features);

        // Edit plan limits & modules
        $this->put("/admin/plans/{$plan->id}", [
            'name' => 'Growth Builder Pro',
            'currency' => 'USD',
            'monthly_price' => 149.00,
            'yearly_price' => 1490.00,
            'trial_days' => 30,
            'display_order' => 1,
            'max_users' => -1,
            'max_sites' => 15,
            'storage_mb' => 51200,
            'modules' => ['sites', 'accounting'],
            'features_text' => 'Full accounting suite',
            'is_active' => 1,
        ])->assertRedirect(route('admin.plans.index'));

        $plan->refresh();
        $this->assertSame('Growth Builder Pro', $plan->name);
        $this->assertSame(-1, $plan->getLimit('max_users'));
        $this->assertTrue($plan->hasModule('accounting'));
        $this->assertFalse($plan->hasModule('budgets'));

        // Toggle active -> inactive -> active
        $this->patch("/admin/plans/{$plan->id}/toggle-status")->assertRedirect();
        $this->assertFalse($plan->fresh()->is_active);

        $this->patch("/admin/plans/{$plan->id}/toggle-status")->assertRedirect();
        $this->assertTrue($plan->fresh()->is_active);

        // Safe delete when no subscriptions exist
        $this->delete("/admin/plans/{$plan->id}")->assertRedirect(route('admin.plans.index'));
        $this->assertSoftDeleted('subscription_plans', ['id' => $plan->id]);
    }

    public function test_dynamic_plan_comparison_page_displays_only_active_plans_from_database(): void
    {
        $activePlan = SubscriptionPlan::create([
            'name' => 'Dynamic Active Plan',
            'slug' => 'dynamic-active',
            'monthly_price' => 89.00,
            'yearly_price' => 890.00,
            'trial_days' => 14,
            'features' => ['Unlimited exports'],
            'is_active' => true,
            'display_order' => 1,
        ]);
        $activePlan->limits()->create(['limit_key' => 'max_users', 'limit_value' => 15]);
        $activePlan->limits()->create(['limit_key' => 'max_sites', 'limit_value' => -1]);
        $activePlan->modules()->create(['module_key' => 'sites', 'is_enabled' => true]);

        SubscriptionPlan::create([
            'name' => 'Hidden Inactive Plan',
            'slug' => 'hidden-inactive',
            'monthly_price' => 999.00,
            'yearly_price' => 9990.00,
            'trial_days' => 0,
            'is_active' => false,
            'display_order' => 2,
        ]);

        $response = $this->get('/plans');
        $response->assertStatus(200)
            ->assertSee('Dynamic Active Plan')
            ->assertSee('89.00')
            ->assertSee('Unlimited')
            ->assertSee('Unlimited exports')
            ->assertDontSee('Hidden Inactive Plan');
    }
}
