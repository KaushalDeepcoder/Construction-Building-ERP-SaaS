<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SiteService
{
    public function __construct(private readonly CurrencyService $currencyService)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $customerIds
     * @param  list<int>  $supervisorIds
     */
    public function createSite(Company $company, array $data, array $customerIds = [], array $supervisorIds = []): Site
    {
        return DB::transaction(function () use ($company, $data, $customerIds, $supervisorIds): Site {
            $customerIds = $this->normalizeIds($customerIds, $data['customer_id'] ?? null);
            $supervisorIds = $this->normalizeIds($supervisorIds, $data['manager_id'] ?? null);

            $data['tenant_id'] = $company->tenant_id;
            $data['company_id'] = $company->id;
            $data['customer_id'] = $customerIds[0] ?? ($data['customer_id'] ?? null);
            $data['manager_id'] = $supervisorIds[0] ?? ($data['manager_id'] ?? null);

            if (empty($data['budget_currency_code'])) {
                $default = $this->currencyService->ensureCompanyHasDefaultCurrency($company);
                $data['budget_currency_code'] = $default->currency->code;
            }

            $site = Site::create($data);
            $this->syncAssignments($site, $company, $customerIds, $supervisorIds);

            return $site->load(['customers', 'managers', 'customer', 'manager']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>|null  $customerIds
     * @param  list<int>|null  $supervisorIds
     */
    public function updateSite(Site $site, Company $company, array $data, ?array $customerIds = null, ?array $supervisorIds = null): Site
    {
        return DB::transaction(function () use ($site, $company, $data, $customerIds, $supervisorIds): Site {
            if ($customerIds !== null) {
                $customerIds = $this->normalizeIds($customerIds, $data['customer_id'] ?? null);
                $data['customer_id'] = $customerIds[0] ?? null;
            }

            if ($supervisorIds !== null) {
                $supervisorIds = $this->normalizeIds($supervisorIds, $data['manager_id'] ?? null);
                $data['manager_id'] = $supervisorIds[0] ?? null;
            }

            $site->update($data);

            if ($customerIds !== null) {
                $site->customers()->sync($this->pivotPayload($company, $customerIds));
            }
            if ($supervisorIds !== null) {
                $site->managers()->sync($this->pivotPayload($company, $supervisorIds));
            }

            return $site->fresh(['customers', 'managers', 'customer', 'manager']) ?? $site;
        });
    }

    /**
     * @return Collection<int, User>
     */
    public function eligibleSupervisors(Company $company): Collection
    {
        return User::query()
            ->where('tenant_id', $company->tenant_id)
            ->where('status', 'active')
            ->whereHas('companies', function ($q) use ($company): void {
                $q->where('companies.id', $company->id)
                    ->where('company_user.status', 'active');
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function eligibleCustomers(Company $company): Collection
    {
        return Customer::withoutCompanyScope()
            ->where('tenant_id', $company->tenant_id)
            ->where(function ($q) use ($company): void {
                $q->where('company_id', $company->id)
                    ->orWhereNull('company_id');
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function deletionBlocker(Site $site): ?string
    {
        if ($site->orders()->whereIn('status', ['pending', 'approved', 'in_progress'])->exists()) {
            return 'This site cannot be deleted because it has active or pending orders.';
        }

        if ($site->purchases()->exists() || $site->expenses()->exists()) {
            return 'This site cannot be deleted because it has linked purchases or expenses.';
        }

        return null;
    }

    /**
     * @param  list<int>  $customerIds
     * @param  list<int>  $supervisorIds
     */
    private function syncAssignments(Site $site, Company $company, array $customerIds, array $supervisorIds): void
    {
        if ($customerIds !== []) {
            $site->customers()->sync($this->pivotPayload($company, $customerIds));
        }

        if ($supervisorIds !== []) {
            $site->managers()->sync($this->pivotPayload($company, $supervisorIds));
        }
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<int>
     */
    private function normalizeIds(array $ids, mixed $fallbackId = null): array
    {
        $normalized = collect($ids)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($normalized === [] && $fallbackId !== null && $fallbackId !== '') {
            $normalized = [(int) $fallbackId];
        }

        return $normalized;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{tenant_id: int, company_id: int}>
     */
    private function pivotPayload(Company $company, array $ids): array
    {
        $payload = [];
        foreach ($ids as $id) {
            $payload[$id] = [
                'tenant_id' => $company->tenant_id,
                'company_id' => $company->id,
            ];
        }

        return $payload;
    }
}
