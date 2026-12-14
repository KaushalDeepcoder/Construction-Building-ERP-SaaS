<?php

namespace App\Services\Erp;

use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Wastage;
use Illuminate\Support\Facades\DB;

class WastageReturnService
{
    public function __construct(private readonly StockLedgerService $stockLedger) {}

    public function approveWastage(Wastage $wastage, ?int $userId = null): Wastage
    {
        return DB::transaction(function () use ($wastage, $userId): Wastage {
            $locked = Wastage::query()->with('items.product.materials')->lockForUpdate()->findOrFail($wastage->id);

            // Clear-and-repost idempotency
            StockMovement::query()
                ->where('reference_type', Wastage::class)
                ->where('reference_id', $locked->id)
                ->update(['status' => false]);

            $locked->update(['status' => 'approved']);

            foreach ($locked->items as $item) {
                if (! $item->adjust_stock || (float) $item->wastage_qty <= 0) {
                    continue;
                }
                if ($item->product?->store === 'lpo') {
                    continue;
                }

                $location = $item->stock_location ?: 'main';
                $this->stockLedger->adjustStock(
                    productId: $item->product_id,
                    quantity: (float) $item->wastage_qty,
                    adjustmentType: 'out',
                    warehouseId: $locked->warehouse_id,
                    siteId: $locked->site_id,
                    notes: "Wastage #{$locked->id} approved",
                    reference: $locked,
                    name: "Wastage #{$locked->id}",
                    location: $location,
                    createdBy: $userId
                );

                // BOM material cascade on main ledger
                if ($location === 'main' && $item->product && $item->product->is_product > 0) {
                    foreach ($item->product->materials as $mat) {
                        $matQty = round((float) $mat->pivot->quantity * (float) $item->wastage_qty, 3);
                        if ($matQty > 0) {
                            $this->stockLedger->adjustStock(
                                productId: $mat->id,
                                quantity: $matQty,
                                adjustmentType: 'out',
                                warehouseId: $locked->warehouse_id,
                                siteId: $locked->site_id,
                                notes: "Wastage #{$locked->id} BOM material deduction",
                                reference: $locked,
                                name: "Wastage #{$locked->id} BOM",
                                location: 'main',
                                createdBy: $userId
                            );
                        }
                    }
                }
            }

            return $locked->fresh('items');
        });
    }

    public function approveReturn(OrderReturn $orderReturn, ?int $userId = null): OrderReturn
    {
        return DB::transaction(function () use ($orderReturn, $userId): OrderReturn {
            $locked = OrderReturn::query()->with('items.product.materials')->lockForUpdate()->findOrFail($orderReturn->id);

            // Clear-and-repost idempotency
            StockMovement::query()
                ->where('reference_type', OrderReturn::class)
                ->where('reference_id', $locked->id)
                ->update(['status' => false]);

            $locked->update(['status' => 'approved']);

            foreach ($locked->items as $item) {
                if (! $item->adjust_stock || (float) $item->return_quantity <= 0) {
                    continue;
                }
                if ($item->product?->store === 'lpo') {
                    continue;
                }

                $location = $item->stock_location ?: 'main';
                $this->stockLedger->adjustStock(
                    productId: $item->product_id,
                    quantity: (float) $item->return_quantity,
                    adjustmentType: 'in',
                    warehouseId: $locked->warehouse_id,
                    siteId: $locked->site_id,
                    notes: "Return #{$locked->id} approved",
                    reference: $locked,
                    name: "Return #{$locked->id}",
                    location: $location,
                    createdBy: $userId
                );

                // BOM material cascade on main ledger
                if ($location === 'main' && $item->product && $item->product->is_product > 0) {
                    foreach ($item->product->materials as $mat) {
                        $matQty = round((float) $mat->pivot->quantity * (float) $item->return_quantity, 3);
                        if ($matQty > 0) {
                            $this->stockLedger->adjustStock(
                                productId: $mat->id,
                                quantity: $matQty,
                                adjustmentType: 'in',
                                warehouseId: $locked->warehouse_id,
                                siteId: $locked->site_id,
                                notes: "Return #{$locked->id} BOM material restore",
                                reference: $locked,
                                name: "Return #{$locked->id} BOM",
                                location: 'main',
                                createdBy: $userId
                            );
                        }
                    }
                }
            }

            return $locked->fresh('items');
        });
    }
}
