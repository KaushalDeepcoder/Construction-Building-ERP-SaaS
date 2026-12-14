<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PlanLimitService
{
    public function getLimit(Tenant $tenant, string $limitKey): ?int
    {
        $subscription = $tenant->latestSubscription()->with('plan.limits')->first();

        if (! $subscription || ! $subscription->plan) {
            return null;
        }

        return $subscription->plan->getLimit($limitKey);
    }

    public function canCreateUser(Tenant $tenant): bool
    {
        $limit = $this->getLimit($tenant, 'max_users');

        if ($limit === null || $limit === -1) {
            return true;
        }

        $currentCount = $tenant->users()->where('is_super_admin', false)->count();

        return $currentCount < $limit;
    }

    public function assertCanCreateUser(Tenant $tenant): void
    {
        if (! $this->canCreateUser($tenant)) {
            $limit = $this->getLimit($tenant, 'max_users');

            throw ValidationException::withMessages([
                'limit' => "Your current plan allows a maximum of {$limit} users. Please upgrade your plan to add more users.",
            ]);
        }
    }

    public function canCreateSite(Tenant $tenant): bool
    {
        $limit = $this->getLimit($tenant, 'max_sites');

        if ($limit === null || $limit === -1) {
            return true;
        }

        if (! Schema::hasTable('sites')) {
            return true;
        }

        $currentCount = \Illuminate\Support\Facades\DB::table('sites')
            ->where('tenant_id', $tenant->id)
            ->whereNull('deleted_at')
            ->count();

        return $currentCount < $limit;
    }

    public function assertCanCreateSite(Tenant $tenant): void
    {
        if (! $this->canCreateSite($tenant)) {
            $limit = $this->getLimit($tenant, 'max_sites');

            throw ValidationException::withMessages([
                'limit' => "Your current plan allows a maximum of {$limit} sites. Please upgrade your plan to add more sites.",
            ]);
        }
    }

    public function canUseStorage(Tenant $tenant, int $additionalBytes): bool
    {
        $limitMb = $this->getLimit($tenant, 'storage_mb');

        if ($limitMb === null || $limitMb === -1) {
            return true;
        }

        $limitBytes = $limitMb * 1024 * 1024;
        $usedBytes = $this->getUsedStorageBytes($tenant);

        return ($usedBytes + $additionalBytes) <= $limitBytes;
    }

    public function getUsedStorageBytes(Tenant $tenant): int
    {
        $total = 0;
        $prefix = "tenants/{$tenant->uuid}";

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($prefix)) {
                foreach (Storage::disk($disk)->allFiles($prefix) as $file) {
                    $total += Storage::disk($disk)->size($file);
                }
            }
        }

        return $total;
    }
}
