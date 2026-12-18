<?php

namespace App\Services\Erp;

use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;

class PurchaseReceivingService
{
    public function __construct(private readonly StockLedgerService $stockLedger, private readonly SiteStockService $siteStock) {}

    public function receive(Purchase $purchase, ?int $userId = null): Purchase
    {
        return DB::transaction(function () use ($purchase, $userId): Purchase {
            $locked = Purchase::query()->with('items.product')->lockForUpdate()->findOrFail($purchase->id);

            foreach ($locked->items as $item) {
                $product = $item->product ?? Product::find($item->product_id);
                if (! $product) {
                    continue;
                }

                $location = $item->stock_location ?: 'main';

                $siteScoped = $locked->site_id !== null;
                $reference = $siteScoped ? $item : $locked;
                $duplicate = $siteScoped
                    ? $this->siteStock->hasMovement($item, $product->id, 'in', (int) $locked->site_id, $location)
                    : $this->stockLedger->hasReferenceMovement(Purchase::class, $locked->id, 'in', $product->id, $location);
                if ($duplicate) {
                    continue;
                }

                $stockQty = $product->purchaseQtyToStock((float) $item->quantity);

                if ($siteScoped) {
                    $this->siteStock->change(
                        siteId: (int) $locked->site_id,
                        productId: $product->id,
                        quantity: $stockQty,
                        direction: 'in',
                        location: $location,
                        reference: $reference,
                        userId: $userId,
                        notes: "Purchase #{$locked->reference_no} received"
                    );

                    continue;
                }

                $this->stockLedger->adjustStock(
                    productId: $product->id,
                    quantity: $stockQty,
                    adjustmentType: 'in',
                    warehouseId: $locked->warehouse_id,
                    siteId: $locked->site_id,
                    notes: "Purchase #{$locked->reference_no} received",
                    reference: $locked,
                    name: "Purchase #{$locked->id}",
                    location: $location,
                    createdBy: $userId
                );
            }

            if ($locked->status !== 'received') {
                $locked->update(['status' => 'received']);
            }

            return $locked->fresh('items');
        });
    }
}
