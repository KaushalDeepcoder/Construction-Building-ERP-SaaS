<?php

namespace App\Services\Erp;

use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockLedgerService
{
    public function availableBalance(int $productId, ?int $warehouseId = null, string $location = 'main'): float
    {
        $query = StockMovement::query()
            ->where('product_id', $productId)
            ->where('location', $location)
            ->where('status', true);

        if ($warehouseId !== null) {
            $query->where('warehouse_id', $warehouseId);
        }

        $latest = $query->orderByDesc('id')->value('balance_after');

        if ($latest !== null) {
            return (float) $latest;
        }

        if ($warehouseId !== null) {
            return (float) (InventoryStock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->value('quantity') ?? 0.0);
        }

        return (float) (Product::query()->whereKey($productId)->value('available_qty') ?? 0.0);
    }

    public function hasReferenceMovement(string $referenceType, int $referenceId, string $adjustmentType, ?int $productId = null, ?string $location = null): bool
    {
        return StockMovement::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('adjustment_type', $adjustmentType)
            ->where('status', true)
            ->when($productId !== null, fn ($q) => $q->where('product_id', $productId))
            ->when($location !== null, fn ($q) => $q->where('location', $location))
            ->exists();
    }

    public function adjustStock(
        int $productId,
        float $quantity,
        string $adjustmentType,
        ?int $warehouseId = null,
        ?int $siteId = null,
        ?string $notes = null,
        ?object $reference = null,
        ?string $name = null,
        string $location = 'main',
        ?int $createdBy = null
    ): StockMovement {
        if ($quantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'Stock quantity cannot be negative.']);
        }

        return DB::transaction(function () use (
            $productId,
            $quantity,
            $adjustmentType,
            $warehouseId,
            $siteId,
            $notes,
            $reference,
            $name,
            $location,
            $createdBy
        ): StockMovement {
            $tenantId = app(TenantContext::class)->getTenantId();
            $companyId = app(CompanyContext::class)->getCompanyId();

            $latestQuery = StockMovement::query()
                ->where('product_id', $productId)
                ->where('location', $location)
                ->where('status', true);

            if ($warehouseId !== null) {
                $latestQuery->where('warehouse_id', $warehouseId);
            }

            $latest = $latestQuery->orderByDesc('id')->lockForUpdate()->first();
            $current = $latest ? (float) $latest->balance_after : (
                $warehouseId !== null
                    ? (float) (InventoryStock::query()
                        ->where('warehouse_id', $warehouseId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->value('quantity') ?? 0.0)
                    : 0.0
            );

            $newBalance = match ($adjustmentType) {
                'in' => round($current + $quantity, 3),
                'out' => round($current - $quantity, 3),
                'adjustment' => round($quantity, 3),
                default => throw ValidationException::withMessages(['adjustment_type' => "Invalid adjustment type: {$adjustmentType}"]),
            };

            if ($adjustmentType === 'out' && $newBalance < -0.0001) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient stock for product #{$productId} at {$location}. Available: {$current}, requested: {$quantity}.",
                ]);
            }

            $newBalance = max(0.0, $newBalance);

            if ($warehouseId !== null) {
                InventoryStock::updateOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'warehouse_id' => $warehouseId,
                        'product_id' => $productId,
                    ],
                    [
                        'company_id' => $companyId,
                        'quantity' => $newBalance,
                    ]
                );
            }

            return StockMovement::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'warehouse_id' => $warehouseId,
                'site_id' => $siteId,
                'product_id' => $productId,
                'adjustment_type' => $adjustmentType,
                'quantity' => round($quantity, 3),
                'balance_after' => $newBalance,
                'location' => $location,
                'reference_type' => $reference ? $reference::class : null,
                'reference_id' => $reference?->id,
                'name' => $name,
                'notes' => $notes,
                'status' => true,
                'created_by' => $createdBy,
            ]);
        });
    }
}
