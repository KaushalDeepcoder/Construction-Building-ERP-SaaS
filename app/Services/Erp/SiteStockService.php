<?php

namespace App\Services\Erp;

use App\Models\Product;
use App\Models\Site;
use App\Models\SiteStockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\SiteAccessService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteStockService
{
    public function hasMovement(object $reference, int $productId, string $direction, int $siteId, string $location = 'main'): bool
    {
        return StockMovement::query()
            ->where('reference_type', $reference::class)
            ->where('reference_id', $reference->id)
            ->where('product_id', $productId)
            ->where('site_id', $siteId)
            ->where('location', $location)
            ->where('adjustment_type', $direction)
            ->where('status', true)
            ->exists();
    }

    public function balance(int $siteId, int $productId, string $location = 'main'): float
    {
        return (float) (SiteStockBalance::query()
            ->where('site_id', $siteId)->where('product_id', $productId)->where('location', $location)->value('quantity') ?? 0);
    }

    public function change(int $siteId, int $productId, float $quantity, string $direction, string $location, object $reference, ?int $userId = null, ?string $notes = null): SiteStockBalance
    {
        if ($quantity <= 0 || ! in_array($direction, ['in', 'out'], true)) {
            throw ValidationException::withMessages(['quantity' => 'A positive quantity and valid stock direction are required.']);
        }

        return DB::transaction(function () use ($siteId, $productId, $quantity, $direction, $location, $reference, $userId, $notes): SiteStockBalance {
            $tenantId = app(TenantContext::class)->getTenantId();
            $companyId = app(CompanyContext::class)->getCompanyId();
            abort_unless($tenantId && $companyId, 403, 'Tenant and company context are required.');

            $siteIsOwned = Site::query()->whereKey($siteId)->where('tenant_id', $tenantId)
                ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
                ->exists();
            $productIsOwned = Product::query()->whereKey($productId)->where('tenant_id', $tenantId)
                ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
                ->exists();
            abort_unless($siteIsOwned && $productIsOwned, 404);
            if ($userId !== null) {
                $site = Site::query()->whereKey($siteId)->firstOrFail();
                $company = app(CompanyContext::class)->getCompany();
                abort_unless($company, 403, 'Company context is required.');
                app(SiteAccessService::class)->assertCanAccess(User::query()->findOrFail($userId), $site, $company);
            }

            $query = SiteStockBalance::query()->where('tenant_id', $tenantId)->where('company_id', $companyId)
                ->where('site_id', $siteId)->where('product_id', $productId)->where('location', $location);

            // Insert the identity before taking a row lock so concurrent first stock events serialize on the unique key.
            DB::table('site_stock_balances')->insertOrIgnore([
                'tenant_id' => $tenantId, 'company_id' => $companyId, 'site_id' => $siteId,
                'product_id' => $productId, 'location' => $location, 'quantity' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $balance = $query->lockForUpdate()->firstOrFail();
            $idempotencyKey = hash('sha256', implode('|', [
                $reference::class, $reference->id, $siteId, $productId, $location, $direction,
            ]));
            if (StockMovement::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return $balance;
            }

            $before = (float) $balance->quantity;
            $after = round($before + ($direction === 'in' ? $quantity : -$quantity), 3);
            if ($after < 0) {
                throw ValidationException::withMessages(['quantity' => "Insufficient site stock. Available: {$before}, requested: {$quantity}."]);
            }

            $balance->update(['quantity' => $after]);
            StockMovement::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'site_id' => $siteId,
                'product_id' => $productId,
                'adjustment_type' => $direction,
                'quantity' => round($quantity, 3),
                'balance_after' => $after,
                'location' => $location,
                'reference_type' => $reference::class,
                'reference_id' => $reference->id,
                'idempotency_key' => $idempotencyKey,
                'name' => class_basename($reference),
                'notes' => $notes,
                'status' => true,
                'created_by' => $userId,
            ]);

            return $balance->refresh();
        });
    }
}
