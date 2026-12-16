<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    /**
     * Safely create a tenant, default settings, default roles, initial admin user,
     * and optional initial subscription inside a database transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTenant(array $data, ?int $createdByUserId = null): Tenant
    {
        return DB::transaction(function () use ($data, $createdByUserId): Tenant {
            $slug = $this->generateUniqueSlug($data['name']);
            $code = $this->generateUniqueCode();
            $status = $data['status'] ?? 'active';

            $tenant = Tenant::create([
                'name' => $data['name'],
                'slug' => $slug,
                'code' => $code,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address_line_1' => $data['address_line_1'] ?? null,
                'address_line_2' => $data['address_line_2'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'country' => $data['country'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'tax_number' => $data['tax_number'] ?? null,
                'status' => $status,
                'activated_at' => $status === 'active' ? now() : null,
            ]);

            $this->seedDefaultSettings($tenant);

            $defaultCompany = Company::create([
                'tenant_id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'code' => $tenant->code,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'address' => $tenant->address_line_1,
                'tin_number' => $tenant->tax_number,
                'status' => 'active',
                'is_default' => true,
            ]);

            app(CurrencyService::class)->ensureCompanyHasDefaultCurrency($defaultCompany, 'USD');

            $adminRole = app(\App\Services\Authorization\RoleService::class)->seedDefaultCompanyRoles($defaultCompany, $createdByUserId);

            if (! empty($data['admin_email'])) {
                $adminUser = User::create([
                    'tenant_id' => $tenant->id,
                    'is_super_admin' => false,
                    'name' => $data['admin_name'] ?: $tenant->name.' Admin',
                    'email' => $data['admin_email'],
                    'phone' => $data['admin_phone'] ?? null,
                    'password' => Hash::make($data['admin_password']),
                    'status' => 'active',
                ]);

                $adminUser->roles()->attach($adminRole->id, [
                    'tenant_id' => $tenant->id,
                    'company_id' => $defaultCompany->id,
                    'created_at' => now(),
                ]);

                $adminUser->tenants()->attach($tenant->id, [
                    'role_id' => $adminRole->id,
                    'status' => 'active',
                    'is_default' => true,
                ]);

                $adminUser->companies()->attach($defaultCompany->id, [
                    'tenant_id' => $tenant->id,
                    'role_id' => $adminRole->id,
                    'status' => 'active',
                    'is_default' => true,
                ]);
            }

            if (! empty($data['plan_id'])) {
                $this->assignInitialSubscription(
                    $tenant,
                    (int) $data['plan_id'],
                    $data['billing_cycle'] ?? 'trial',
                    $createdByUserId
                );
            }

            return $tenant;
        });
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $counter = 1;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    private function generateUniqueCode(): string
    {
        $nextNumber = ((int) Tenant::withTrashed()->max('id')) + 1;
        do {
            $code = 'COMP-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (Tenant::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function seedDefaultSettings(Tenant $tenant): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'currency', 'value' => 'USD', 'type' => 'string'],
            ['group' => 'general', 'key' => 'timezone', 'value' => 'UTC', 'type' => 'string'],
            ['group' => 'general', 'key' => 'date_format', 'value' => 'Y-m-d', 'type' => 'string'],
        ];

        foreach ($defaults as $item) {
            TenantSetting::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'group' => $item['group'],
                'key' => $item['key'],
                'value' => $item['value'],
                'type' => $item['type'],
            ]);
        }
    }

    private function seedDefaultRoles(Tenant $tenant): Role
    {
        $allTenantPermissionIds = Permission::query()
            ->where('scope', 'tenant')
            ->pluck('id')
            ->all();

        $adminRole = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Company Admin',
            'slug' => 'company-admin',
            'description' => 'Full access to company workspace',
            'is_system' => true,
        ]);

        if (! empty($allTenantPermissionIds)) {
            $adminRole->permissions()->attach($allTenantPermissionIds, ['created_at' => now()]);
        }

        foreach (['Manager', 'Accountant', 'Site Manager', 'Store Manager'] as $roleName) {
            Role::create([
                'tenant_id' => $tenant->id,
                'name' => $roleName,
                'slug' => Str::slug($roleName),
                'is_system' => true,
            ]);
        }

        return $adminRole;
    }

    private function assignInitialSubscription(Tenant $tenant, int $planId, string $cycle, ?int $createdByUserId): void
    {
        $plan = SubscriptionPlan::query()->findOrFail($planId);
        $now = now();

        if ($cycle === 'trial' && $plan->trial_days > 0) {
            $status = 'trial';
            $amount = 0.00;
            $endsAt = $now->copy()->addDays($plan->trial_days);
        } else {
            $cycle = $cycle === 'yearly' ? 'yearly' : 'monthly';
            $status = 'pending_payment';
            $amount = $cycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
            $endsAt = $cycle === 'yearly' ? $now->copy()->addYear() : $now->copy()->addMonth();
        }

        $subscription = Subscription::withoutTenantScope()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $cycle,
            'status' => $status,
            'amount' => $amount,
            'currency' => $plan->currency,
            'trial_starts_at' => $status === 'trial' ? $now : null,
            'trial_ends_at' => $status === 'trial' ? $endsAt : null,
            'starts_at' => $now,
            'ends_at' => $endsAt,
            'created_by' => $createdByUserId,
        ]);

        if ($amount > 0) {
            $invoiceNumber = 'INV-'.date('Y').'-'.str_pad((string) (SubscriptionInvoice::withoutTenantScope()->max('id') + 1), 5, '0', STR_PAD_LEFT);
            SubscriptionInvoice::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $amount,
                'total_amount' => $amount,
                'currency' => $plan->currency,
                'status' => 'unpaid',
                'issued_at' => $now,
                'due_at' => $now->copy()->addDays(7),
                'billing_snapshot' => [
                    'tenant_name' => $tenant->name,
                    'plan_name' => $plan->name,
                    'billing_cycle' => $cycle,
                ],
            ]);
        }

        SubscriptionHistory::withoutTenantScope()->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'to_plan_id' => $plan->id,
            'action' => $status === 'trial' ? 'trial_started' : 'created',
            'to_status' => $status,
            'performed_by' => $createdByUserId,
        ]);
    }
}
