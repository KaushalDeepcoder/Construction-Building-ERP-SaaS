<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Domain;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperAdminCompleteAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'name' => 'Super Admin',
            'email' => 'sa-complete@test.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
    }

    public function test_company_logo_upload_validation_replacement_and_removal(): void
    {
        Storage::fake('public');
        $sa = $this->createSuperAdmin();

        // 1. Invalid file rejected
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($sa)
            ->post(route('admin.tenants.store'), [
                'name' => 'Bad Logo Co',
                'email' => 'bad@co.test',
                'status' => 'active',
                'logo' => $badFile,
            ])
            ->assertSessionHasErrors('logo');

        // 2. Create without logo
        $this->actingAs($sa)
            ->post(route('admin.tenants.store'), [
                'name' => 'No Logo Co',
                'email' => 'nologo@co.test',
                'status' => 'active',
            ])
            ->assertRedirect();

        $noLogoTenant = Tenant::where('email', 'nologo@co.test')->firstOrFail();
        $this->assertNull($noLogoTenant->logo_path);

        // 3. Create with valid logo
        $logo1 = UploadedFile::fake()->image('logo1.png', 100, 100);
        $this->actingAs($sa)
            ->post(route('admin.tenants.store'), [
                'name' => 'Logo Co',
                'email' => 'logo@co.test',
                'status' => 'active',
                'logo' => $logo1,
            ])
            ->assertRedirect();

        $tenant = Tenant::where('email', 'logo@co.test')->firstOrFail();
        $firstPath = $tenant->logo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertEquals($firstPath, $tenant->defaultCompany()->first()->logo_path);

        // 4. Replace logo -> old file deleted, new file stored
        $logo2 = UploadedFile::fake()->image('logo2.jpg', 120, 120);
        $this->actingAs($sa)
            ->put(route('admin.tenants.update', $tenant), [
                'name' => 'Logo Co',
                'email' => 'logo@co.test',
                'status' => 'active',
                'logo' => $logo2,
            ])
            ->assertRedirect();

        $secondPath = $tenant->fresh()->logo_path;
        $this->assertNotEquals($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 5. Remove logo
        $this->actingAs($sa)
            ->put(route('admin.tenants.update', $tenant), [
                'name' => 'Logo Co',
                'email' => 'logo@co.test',
                'status' => 'active',
                'remove_logo' => 1,
            ])
            ->assertRedirect();

        $this->assertNull($tenant->fresh()->logo_path);
        Storage::disk('public')->assertMissing($secondPath);

        // Sub-company visible on tenants.show
        $this->actingAs($sa)
            ->get(route('admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Operating Companies');
    }

    public function test_domain_company_mapping_subscription_change_plan_invoice_print_reports_and_settings(): void
    {
        Storage::fake('public');
        $sa = $this->createSuperAdmin();

        $tenant = Tenant::create(['name' => 'Omni Co', 'slug' => 'omni', 'code' => 'OMN', 'email' => 'omni@co.test', 'status' => 'active']);
        $company = Company::create(['tenant_id' => $tenant->id, 'name' => 'Omni Builder', 'slug' => 'omni-b', 'code' => 'OMB', 'status' => 'active', 'is_default' => true]);

        // Domain company mapping & delete protection when assigned
        $domain = Domain::create(['domain' => 'omni.test', 'type' => 'shared', 'is_verified' => true, 'verified_at' => now(), 'status' => 'active']);
        $this->actingAs($sa)->post(route('admin.domains.attach-company', $domain), ['company_id' => $company->id, 'is_primary' => 1])->assertRedirect();
        $this->assertCount(1, $domain->companies()->get());
        $this->actingAs($sa)->delete(route('admin.domains.destroy', $domain))->assertSessionHasErrors('domain');
        $this->assertDatabaseHas('domains', ['id' => $domain->id]);
        $this->actingAs($sa)->delete(route('admin.domains.detach-company', [$domain, $company]))->assertRedirect();
        $this->assertCount(0, $domain->companies()->get());
        $this->actingAs($sa)->delete(route('admin.domains.destroy', $domain))->assertRedirect(route('admin.domains.index'));
        $this->assertDatabaseMissing('domains', ['id' => $domain->id]);

        // Subscription change plan & renew
        $plan1 = SubscriptionPlan::create(['name' => 'Basic', 'slug' => 'basic-s', 'monthly_price' => 30, 'yearly_price' => 300, 'currency' => 'USD', 'is_active' => true]);
        $plan2 = SubscriptionPlan::create(['name' => 'Enterprise', 'slug' => 'ent-s', 'monthly_price' => 120, 'yearly_price' => 1200, 'currency' => 'USD', 'is_active' => true]);

        $this->actingAs($sa)->post(route('admin.subscriptions.store'), [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan1->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ])->assertRedirect();

        $sub = Subscription::withoutTenantScope()->firstOrFail();
        $this->actingAs($sa)->post(route('admin.subscriptions.change-plan', $sub), [
            'plan_id' => $plan2->id,
            'billing_cycle' => 'yearly',
        ])->assertRedirect();
        $this->assertEquals($plan2->id, $sub->fresh()->plan_id);

        $this->actingAs($sa)->post(route('admin.subscriptions.renew', $sub))->assertRedirect();

        // Invoice print view
        $invoice = SubscriptionInvoice::withoutTenantScope()->firstOrFail();
        $this->actingAs($sa)->get(route('admin.invoices.print', $invoice))->assertOk()->assertSee($invoice->invoice_number);

        // Platform Reports CSV export
        $this->actingAs($sa)->get(route('admin.reports.index', ['export' => 'csv']))->assertOk();

        // Platform Settings with logo & timezone
        $platLogo = UploadedFile::fake()->image('plat.png', 100, 100);
        $this->actingAs($sa)->put(route('admin.settings.update'), [
            'platform_name' => 'My Construction SaaS',
            'support_email' => 'help@myerp.test',
            'contact_phone' => '555-0100',
            'timezone' => 'Asia/Kolkata',
            'default_currency' => 'USD',
            'invoice_prefix' => 'INV',
            'tax_rate' => 15,
            'default_trial_days' => 14,
            'platform_logo' => $platLogo,
        ])->assertRedirect();

        $this->assertSame('Asia/Kolkata', PlatformSetting::getValue('general', 'timezone'));
        $this->assertTrue(AuditLog::query()->where('event', 'platform.settings_updated')->exists());

        $storedPlatformLogo = PlatformSetting::getValue('general', 'platform_logo');
        $this->assertNotEmpty($storedPlatformLogo);

        // Super Admin Profile avatar update
        $avatarFile = UploadedFile::fake()->image('avatar.png', 100, 100);
        $this->actingAs($sa)->put(route('admin.profile.update'), [
            'name' => $sa->name,
            'email' => $sa->email,
            'avatar' => $avatarFile,
        ])->assertRedirect();

        $storedAvatar = $sa->fresh()->avatar_path;
        $this->assertNotEmpty($storedAvatar);

        // Verify updated platform name, platform logo, profile avatar, title, and favicon render in Super Admin panel
        $this->actingAs($sa->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('My Construction SaaS')
            ->assertSee($storedPlatformLogo)
            ->assertSee($storedAvatar)
            ->assertSee('<title>My Construction SaaS</title>', false)
            ->assertSee('<link rel="icon" href="' . asset('storage/' . $storedPlatformLogo) . '">', false)
            ->assertDontSee('TailAdmin - Laravel Dashboard Template');
    }
}
