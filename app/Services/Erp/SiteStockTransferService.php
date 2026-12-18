<?php

namespace App\Services\Erp;

use App\Models\Site;
use App\Models\SiteStockTransfer;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\SiteAccessService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteStockTransferService
{
    public function __construct(private readonly SiteStockService $stock, private readonly SiteAccessService $siteAccess) {}

    public function create(array $data, int $userId): SiteStockTransfer
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();
        abort_unless($tenantId && $companyId, 403);
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);

        return DB::transaction(function () use ($data, $userId, $tenantId, $companyId, $company): SiteStockTransfer {
            $sites = Site::query()->whereIn('id', [$data['from_site_id'], $data['to_site_id']])->get();
            if ($sites->count() !== 2 || $sites->contains(fn (Site $site) => ($site->company_id !== null && (int) $site->company_id !== $companyId) || (int) $site->tenant_id !== $tenantId)) {
                throw ValidationException::withMessages(['from_site_id' => 'Both sites must belong to the active company.']);
            }
            if ((int) $data['from_site_id'] === (int) $data['to_site_id']) {
                throw ValidationException::withMessages(['to_site_id' => 'Source and destination sites must be different.']);
            }
            $actor = User::query()->findOrFail($userId);
            foreach ($sites as $site) {
                $this->siteAccess->assertCanAccess($actor, $site, $company);
            }

            $transfer = SiteStockTransfer::create([
                'tenant_id' => $tenantId, 'company_id' => $companyId,
                'reference_no' => $data['reference_no'], 'from_site_id' => $data['from_site_id'], 'to_site_id' => $data['to_site_id'],
                'transfer_date' => $data['transfer_date'], 'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null, 'status' => 'pending_approval', 'created_by' => $userId,
            ]);

            foreach ($data['items'] as $item) {
                $transfer->items()->create([
                    'tenant_id' => $tenantId, 'company_id' => $companyId, 'product_id' => $item['product_id'],
                    'location' => $item['location'] ?? 'main', 'quantity' => $item['quantity'],
                ]);
            }

            return $transfer->load('items.product', 'fromSite', 'toSite');
        });
    }

    public function approve(SiteStockTransfer $transfer, int $userId): SiteStockTransfer
    {
        return $this->transition($transfer, 'pending_approval', 'approved', ['approved_by' => $userId, 'approved_at' => now()], $userId);
    }

    public function dispatch(SiteStockTransfer $transfer, int $userId): SiteStockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId): SiteStockTransfer {
            $locked = SiteStockTransfer::query()->with('items')->lockForUpdate()->findOrFail($transfer->id);
            $this->assertState($locked, 'approved');
            $this->assertActorCanAccessSites($locked, $userId);
            foreach ($locked->items->sortBy(fn ($item) => sprintf('%020d:%s', $item->product_id, $item->location)) as $item) {
                $this->stock->change($locked->from_site_id, $item->product_id, (float) $item->quantity, 'out', $item->location, $item, $userId, "Transfer {$locked->reference_no} dispatched");
            }
            $locked->update(['status' => 'in_transit', 'dispatched_by' => $userId, 'dispatched_at' => now()]);

            return $locked->fresh(['items.product', 'fromSite', 'toSite']);
        });
    }

    public function receive(SiteStockTransfer $transfer, int $userId): SiteStockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId): SiteStockTransfer {
            $locked = SiteStockTransfer::query()->with('items')->lockForUpdate()->findOrFail($transfer->id);
            $this->assertState($locked, 'in_transit');
            $this->assertActorCanAccessSites($locked, $userId);
            foreach ($locked->items->sortBy(fn ($item) => sprintf('%020d:%s', $item->product_id, $item->location)) as $item) {
                $this->stock->change($locked->to_site_id, $item->product_id, (float) $item->quantity, 'in', $item->location, $item, $userId, "Transfer {$locked->reference_no} received");
                $item->update(['received_quantity' => $item->quantity]);
            }
            $locked->update(['status' => 'received', 'received_by' => $userId, 'received_at' => now()]);

            return $locked->fresh(['items.product', 'fromSite', 'toSite']);
        });
    }

    public function reject(SiteStockTransfer $transfer, int $userId): SiteStockTransfer
    {
        return $this->transition($transfer, 'pending_approval', 'rejected', ['rejected_by' => $userId, 'rejected_at' => now()], $userId);
    }

    public function cancel(SiteStockTransfer $transfer, int $userId): SiteStockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId): SiteStockTransfer {
            $locked = SiteStockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if (! in_array($locked->status, ['pending_approval', 'approved'], true)) {
                throw ValidationException::withMessages(['status' => 'Only pending or approved transfers can be cancelled.']);
            }
            $this->assertActorCanAccessSites($locked, $userId);
            $locked->update(['status' => 'cancelled', 'cancelled_by' => $userId, 'cancelled_at' => now()]);

            return $locked->fresh(['items.product', 'fromSite', 'toSite']);
        });
    }

    private function transition(SiteStockTransfer $transfer, string $from, string $to, array $attributes, int $userId): SiteStockTransfer
    {
        return DB::transaction(function () use ($transfer, $from, $to, $attributes, $userId): SiteStockTransfer {
            $locked = SiteStockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $this->assertState($locked, $from);
            $this->assertActorCanAccessSites($locked, $userId);
            $locked->update($attributes + ['status' => $to]);

            return $locked->fresh(['items.product', 'fromSite', 'toSite']);
        });
    }

    private function assertActorCanAccessSites(SiteStockTransfer $transfer, int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $this->siteAccess->assertCanAccess($user, $transfer->fromSite, $company);
        $this->siteAccess->assertCanAccess($user, $transfer->toSite, $company);
    }

    private function assertState(SiteStockTransfer $transfer, string $expected): void
    {
        if ($transfer->status !== $expected) {
            throw ValidationException::withMessages(['status' => "Transfer must be {$expected}; current status is {$transfer->status}."]);
        }
    }
}
