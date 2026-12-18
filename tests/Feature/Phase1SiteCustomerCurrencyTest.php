<?php

namespace Tests\Feature;

use App\Enums\SiteType;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Authorization\RoleService;
use App\Services\CurrencyService;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase1SiteCustomerCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function provisionTenantWithAdmin(string $name = 'BuildCorp', string $email = 'admin@buildcorp.test'): array
    {
        $plan = SubscriptionPlan::create([
            'name' => $name.' Plan',
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'monthly_price' => 99,
            'yearly_price' => 990,
            'trial_days' => 14,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        foreach (['sites', 'customers', 'settings', 'reports'] as $mod) {
            $plan->modules()->create(['module_key' => $mod, 'is_enabled' => true]);
        }

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => $name,
            'email' => 'info-'.uniqid().'@test.com',
            'status' => 'active',
            'admin_name' => $name.' Admin',
            'admin_email' => $email,
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $company = $tenant->defaultCompany()->firstOrFail();
        $admin = $tenant->users()->firstOrFail();

        return [$tenant, $company, $admin];
    }

    private function createCompanyMember(Company $company, User $actor, string $email, array $permissionSlugs = ['sites.view']): User
    {
        $role = app(RoleService::class)->createRole($company, $actor, [
            'name' => 'Custom '.uniqid(),
            'permission_ids' => Permission::query()->whereIn('slug', $permissionSlugs)->pluck('id')->all(),
        ]);

        $user = User::create([
            'tenant_id' => $company->tenant_id,
            'is_super_admin' => false,
            'name' => 'User '.uniqid(),
            'email' => $email,
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);

        $user->tenants()->attach($company->tenant_id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($company->id, ['tenant_id' => $company->tenant_id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->roles()->attach($role->id, ['tenant_id' => $company->tenant_id, 'company_id' => $company->id, 'created_at' => now()]);

        return $user;
    }

    public function test_company_settings_and_multi_currency_lifecycle(): void
    {
        [$tenant, $company, $admin] = $this->provisionTenantWithAdmin('Alpha Build', 'alpha@test.com');

        // Update extended ERP company settings
        $this->actingAs($admin)
            ->put(route('company.settings.update'), [
                'name' => 'Alpha Build LLC',
                'email' => 'contact@alphabuild.test',
                'phone' => '+971501234567',
                'website' => 'https://alphabuild.test',
                'tagline' => 'Quality Construction',
                'header_text' => 'ISO Certified Builder',
                'tin_number' => 'TIN-9988',
                'vat_number' => 'VAT-7766',
                'vat_percent' => 5.0,
                'bank_name' => 'Emirates Bank',
                'bank_account_name' => 'Alpha Build LLC',
                'account_number' => '1234567890',
                'bank_branch' => 'Dubai Main',
                'quotation_api_sites' => '1',
                'timezone' => 'Asia/Dubai',
                'date_format' => 'd/m/Y',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertSame('Alpha Build LLC', $company->name);
        $this->assertSame('https://alphabuild.test', $company->website);
        $this->assertSame('VAT-7766', $company->vat_number);
        $this->assertTrue($company->quotation_api_sites);

        // Enable INR and AED
        $inr = Currency::query()->where('code', 'INR')->firstOrFail();
        $aed = Currency::query()->where('code', 'AED')->firstOrFail();
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('company.settings.currencies.enable'), [
                'currency_id' => $inr->id,
                'exchange_rate' => 0.012,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('company.settings.currencies.enable'), [
                'currency_id' => $aed->id,
                'exchange_rate' => 0.272,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Reject setting default currency to EUR (not enabled for company)
        $this->actingAs($admin)
            ->patch(route('company.settings.currencies.default', $eur->id))
            ->assertSessionHasErrors('default_currency_id');

        // Set default to INR
        $this->actingAs($admin)
            ->patch(route('company.settings.currencies.default', $inr->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('INR', $company->fresh()->default_currency_code);

        // Create a site using AED budget currency
        $this->actingAs($admin)
            ->post(route('company.sites.store'), [
                'code' => 'SITE-DXB-1',
                'name' => 'Dubai Tower',
                'location' => 'Business Bay',
                'estimated_budget' => 250000,
                'budget_currency_code' => 'AED',
                'status' => 'active',
            ])
            ->assertRedirect(route('company.sites.index'));

        $site = Site::withoutCompanyScope()->where('code', 'SITE-DXB-1')->firstOrFail();
        $this->assertSame('AED', $site->budget_currency_code);
        $this->assertStringContainsString('د.إ', $site->formattedBudget());

        // Prevent disabling AED because it is used by SITE-DXB-1
        $this->actingAs($admin)
            ->delete(route('company.settings.currencies.disable', $aed->id))
            ->assertSessionHasErrors('currency');

        // Changing company default currency to USD does NOT alter historical site budget currency (still AED)
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('company.settings.currencies.default', $usd->id))
            ->assertRedirect();

        $this->assertSame('AED', $site->fresh()->budget_currency_code);
    }

    public function test_default_currency_rebases_future_rates_and_rejects_implicit_foreign_rates(): void
    {
        [, $company] = $this->provisionTenantWithAdmin('Rate Rebase Co', 'rates@test.com');
        $inr = Currency::query()->where('code', 'INR')->firstOrFail();
        $aed = Currency::query()->where('code', 'AED')->firstOrFail();
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();
        $currencies = app(CurrencyService::class);
        $currencies->enableCurrency($company, $inr->id, 0.012);
        $currencies->enableCurrency($company, $aed->id, 0.272);

        $currencies->setDefaultCurrency($company, $inr->id);
        $this->assertSame('INR', $company->fresh()->default_currency_code);
        $this->assertEquals(1.0, $currencies->transactionRateFor($company, 'INR'));
        $this->assertEqualsWithDelta(22.666667, $currencies->transactionRateFor($company, 'AED'), 0.000001);
        $this->assertSame(23.0, $currencies->transactionRateFor($company, 'AED', 23.0));

        try {
            $currencies->transactionRateFor($company, 'EUR');
            $this->fail('A currency that is not enabled must not silently use a rate of 1.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('currency', $exception->errors());
        }

        try {
            $currencies->transactionRateFor($company, 'INR', 2.0);
            $this->fail('The company default currency rate must remain 1.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('exchange_rate', $exception->errors());
        }

        $usd = Currency::query()->where('code', 'USD')->firstOrFail();
        $currencies->setDefaultCurrency($company, $usd->id);
        $this->assertEqualsWithDelta(0.272, $currencies->transactionRateFor($company, 'AED'), 0.000001);
    }

    public function test_customer_crud_multi_site_and_safe_deletion(): void
    {
        [$tenantA, $companyA, $adminA] = $this->provisionTenantWithAdmin('Cust Co A', 'custa@test.com');
        [$tenantB, $companyB, $adminB] = $this->provisionTenantWithAdmin('Cust Co B', 'custb@test.com');

        // Create customer in Company A
        $this->actingAs($adminA)
            ->post(route('company.customers.store'), [
                'code' => 'C-101',
                'name' => 'Horizon Developers',
                'email' => 'horizon@client.test',
                'phone' => '+91 9876543210',
                'tax_number' => 'GST24ABCDE',
                'address' => 'SG Highway, Ahmedabad',
                'notes' => 'VIP Client',
                'is_active' => 1,
            ])
            ->assertRedirect(route('company.customers.index'));

        $customer = Customer::withoutCompanyScope()->where('code', 'C-101')->firstOrFail();
        $this->assertSame($companyA->id, $customer->company_id);

        // Edit customer
        $this->actingAs($adminA)
            ->put(route('company.customers.update', $customer), [
                'code' => 'C-101',
                'name' => 'Horizon Developers Pvt Ltd',
                'email' => 'horizon@client.test',
                'phone' => '+91 9876543210',
                'is_active' => 1,
            ])
            ->assertRedirect(route('company.customers.index'));

        $this->assertSame('Horizon Developers Pvt Ltd', $customer->fresh()->name);

        // Cross-company isolation: Admin B cannot view, edit, or delete Company A's customer
        $this->actingAs($adminB)->get(route('company.customers.show', $customer))->assertNotFound();
        $this->actingAs($adminB)->get(route('company.customers.edit', $customer))->assertNotFound();
        $this->actingAs($adminB)->delete(route('company.customers.destroy', $customer))->assertNotFound();

        // Assign customer to 2 sites
        $this->actingAs($adminA)->post(route('company.sites.store'), [
            'code' => 'S-01',
            'name' => 'Site One',
            'estimated_budget' => 10000,
            'status' => 'active',
            'customer_ids' => [$customer->id],
        ])->assertRedirect();

        $this->actingAs($adminA)->post(route('company.sites.store'), [
            'code' => 'S-02',
            'name' => 'Site Two',
            'estimated_budget' => 20000,
            'status' => 'planned',
            'customer_ids' => [$customer->id],
        ])->assertRedirect();

        $this->assertCount(2, $customer->fresh()->sites);

        // Safe delete blocks deletion while assigned to sites
        $this->actingAs($adminA)
            ->delete(route('company.customers.destroy', $customer))
            ->assertSessionHasErrors('customer');
        $this->assertNull($customer->fresh()->deleted_at);

        // Create an unassigned customer and delete safely
        $this->actingAs($adminA)->post(route('company.customers.store'), [
            'code' => 'C-DEL',
            'name' => 'Temp Customer',
            'is_active' => 1,
        ])->assertRedirect();
        $tempCustomer = Customer::withoutCompanyScope()->where('code', 'C-DEL')->firstOrFail();

        $this->actingAs($adminA)
            ->delete(route('company.customers.destroy', $tempCustomer))
            ->assertRedirect(route('company.customers.index'));
        $this->assertSoftDeleted('customers', ['id' => $tempCustomer->id]);
    }

    public function test_site_multi_customer_multi_supervisor_validation_and_isolation(): void
    {
        [$tenantA, $companyA, $adminA] = $this->provisionTenantWithAdmin('Site Co A', 'sitea@test.com');
        [$tenantB, $companyB, $adminB] = $this->provisionTenantWithAdmin('Site Co B', 'siteb@test.com');

        $sup1 = $this->createCompanyMember($companyA, $adminA, 'sup1@sitea.test', ['sites.view']);
        $sup2 = $this->createCompanyMember($companyA, $adminA, 'sup2@sitea.test', ['sites.view']);

        $cust1 = Customer::create(['tenant_id' => $tenantA->id, 'company_id' => $companyA->id, 'code' => 'CA-1', 'name' => 'Customer One', 'is_active' => true]);
        $cust2 = Customer::create(['tenant_id' => $tenantA->id, 'company_id' => $companyA->id, 'code' => 'CA-2', 'name' => 'Customer Two', 'is_active' => true]);
        $custB = Customer::create(['tenant_id' => $tenantB->id, 'company_id' => $companyB->id, 'code' => 'CB-1', 'name' => 'Customer Beta', 'is_active' => true]);

        $inr = Currency::query()->where('code', 'INR')->firstOrFail();
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();
        app(CurrencyService::class)->enableCurrency($companyA, $inr->id, 0.012, false);

        // Reject unenabled currency (EUR), invalid dates, negative budget, cross-company customer & supervisor
        $this->actingAs($adminA)
            ->post(route('company.sites.store'), [
                'code' => 'BAD-1',
                'name' => 'Invalid Site',
                'start_date' => '2026-05-10',
                'expected_end_date' => '2026-05-01',
                'estimated_budget' => -500,
                'budget_currency_code' => 'EUR',
                'customer_ids' => [$custB->id],
                'supervisor_ids' => [$adminB->id],
                'status' => 'active',
            ])
            ->assertSessionHasErrors([
                'expected_end_date',
                'estimated_budget',
                'budget_currency_code',
                'customer_ids.0',
                'supervisor_ids.0',
            ]);

        // Valid create with multiple customers, multiple supervisors, SiteType, work_type, INR currency
        $this->actingAs($adminA)
            ->post(route('company.sites.store'), [
                'code' => 'SITE-M1',
                'name' => 'Metro Phase 1',
                'location' => 'Sector 21',
                'nearby_store' => 'hardware_store',
                'type' => SiteType::Commercial->value,
                'work_type' => 'Structural & Civil',
                'start_date' => '2026-01-01',
                'expected_end_date' => '2026-12-31',
                'expected_delivery_date' => '2026-12-15',
                'estimated_budget' => 1500000.50,
                'budget_currency_code' => 'INR',
                'customer_ids' => [$cust1->id, $cust2->id],
                'supervisor_ids' => [$sup1->id, $sup2->id],
                'status' => 'active',
                'description' => 'Commercial tower project',
            ])
            ->assertRedirect(route('company.sites.index'));

        $site = Site::withoutCompanyScope()->where('code', 'SITE-M1')->firstOrFail();
        $this->assertCount(2, $site->customers);
        $this->assertCount(2, $site->managers);
        $this->assertSame('INR', $site->budget_currency_code);
        $this->assertSame(SiteType::Commercial->value, $site->type);
        $this->assertStringContainsString('₹', $site->formattedBudget());

        // Edit site: remove cust2 and sup2
        $this->actingAs($adminA)
            ->put(route('company.sites.update', $site), [
                'code' => 'SITE-M1',
                'name' => 'Metro Phase 1 Updated',
                'location' => 'Sector 21',
                'estimated_budget' => 1600000,
                'budget_currency_code' => 'INR',
                'customer_ids' => [$cust1->id],
                'supervisor_ids' => [$sup1->id],
                'status' => 'active',
            ])
            ->assertRedirect(route('company.sites.index'));

        $site->refresh();
        $this->assertCount(1, $site->customers);
        $this->assertCount(1, $site->managers);
        $this->assertSame($cust1->id, $site->customers->first()->id);
        $this->assertSame($sup1->id, $site->managers->first()->id);

        // Listing filters & search & show page
        $this->actingAs($adminA)
            ->get(route('company.sites.index', ['customer_id' => $cust1->id, 'supervisor_id' => $sup1->id, 'type' => SiteType::Commercial->value]))
            ->assertOk()
            ->assertSee('Metro Phase 1 Updated');

        $this->actingAs($adminA)
            ->get(route('company.sites.show', $site))
            ->assertOk()
            ->assertSee('Customer One')
            ->assertSee($sup1->name);

        // Cross-company isolation: Admin B cannot view/edit/delete Company A site
        $this->actingAs($adminB)->get(route('company.sites.show', $site))->assertNotFound();
        $this->actingAs($adminB)->get(route('company.sites.edit', $site))->assertNotFound();
        $this->actingAs($adminB)->delete(route('company.sites.destroy', $site))->assertNotFound();

        // RBAC check: sup1 only has sites.view -> cannot access sites.create or customers.index
        $this->actingAs($sup1)->get(route('company.sites.index'))->assertOk();
        $this->actingAs($sup1)->get(route('company.sites.create'))->assertForbidden();
        $this->actingAs($sup1)->get(route('company.customers.index'))->assertForbidden();
    }

    public function test_phase_1_views_have_no_inline_scripts_or_handlers(): void
    {
        $views = [
            resource_path('views/company/settings/index.blade.php'),
            resource_path('views/company/customers/index.blade.php'),
            resource_path('views/company/customers/create.blade.php'),
            resource_path('views/company/customers/edit.blade.php'),
            resource_path('views/company/customers/show.blade.php'),
            resource_path('views/company/customers/_form.blade.php'),
            resource_path('views/company/sites/index.blade.php'),
            resource_path('views/company/sites/create.blade.php'),
            resource_path('views/company/sites/edit.blade.php'),
            resource_path('views/company/sites/show.blade.php'),
            resource_path('views/company/sites/_form.blade.php'),
            resource_path('views/components/form/multi-select.blade.php'),
        ];

        foreach ($views as $path) {
            $contents = file_get_contents($path);
            $this->assertStringNotContainsString('<script', $contents, "Inline <script> found in {$path}");
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit)=/i', $contents, "Inline event handler found in {$path}");
            $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $contents, "Inline style= found in {$path}");
        }
    }
}
