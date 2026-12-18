<?php

namespace App\Services\Erp;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public function __construct(private readonly StockLedgerService $stockLedger, private readonly SiteStockService $siteStock) {}

    public function approve(Order $order, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $userId): Order {
            $locked = Order::query()->with(['items.product', 'customProducts'])->lockForUpdate()->findOrFail($order->id);

            if (in_array($locked->status, ['delivered', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages(['status' => "Cannot approve an order in '{$locked->status}' status."]);
            }

            foreach ($locked->items as $item) {
                $this->deductItemStock($locked, $item, $userId);
                $item->update(['status' => 'approved']);
            }

            $productStatus = $locked->product_status ?? [];
            $productStatus['hardware'] = 'approved';
            $productStatus['workshop'] = 'approved';
            if ($locked->is_lpo) {
                $productStatus['lpo'] = 'approved';
            }

            $locked->update([
                'status' => 'approved',
                'product_status' => $productStatus,
            ]);

            return $locked->fresh(['items', 'customProducts']);
        });
    }

    public function markOutForDelivery(Order $order, ?string $driverName = null, ?string $vehicleNumber = null, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $driverName, $vehicleNumber, $userId): Order {
            $locked = Order::query()->with(['items.product', 'customProducts'])->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Order must be approved before dispatch.']);
            }

            // Custom product connected materials deduct when entering outfordelivery
            foreach ($locked->customProducts as $custom) {
                $details = $custom->product_details ?? [];
                foreach ($details['connected_products'] ?? [] as $cp) {
                    $pid = (int) ($cp['product_id'] ?? 0);
                    $qty = (float) ($cp['quantity'] ?? 0) * (float) $custom->quantity;
                    if ($pid > 0 && $qty > 0 && ! $this->stockLedger->hasReferenceMovement(Order::class, $locked->id, 'out', $pid, 'workshop_store')) {
                        if ($locked->site_id) {
                            $this->siteStock->change((int) $locked->site_id, $pid, $qty, 'out', 'workshop_store', $locked, $userId, "Order #{$locked->order_number} custom product deduction");

                            continue;
                        }

                        $this->stockLedger->adjustStock(
                            productId: $pid,
                            quantity: $qty,
                            adjustmentType: 'out',
                            warehouseId: null,
                            siteId: $locked->site_id,
                            notes: "Order #{$locked->order_number} custom product deduction",
                            reference: $locked,
                            name: "Order #{$locked->id} - Custom Product",
                            location: 'workshop_store',
                            createdBy: $userId
                        );
                    }
                }
            }

            $locked->items()->update(['status' => 'outfordelivery']);

            $productStatus = $locked->product_status ?? [];
            $productStatus['custom'] = 'outfordelivery';

            $locked->update([
                'status' => 'outfordelivery',
                'driver_name' => $driverName ?? $locked->driver_name,
                'vehicle_number' => $vehicleNumber ?? $locked->vehicle_number,
                'product_status' => $productStatus,
            ]);

            return $locked->fresh();
        });
    }

    public function markDelivered(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, ['approved', 'outfordelivery'], true)) {
                throw ValidationException::withMessages(['status' => 'Order must be approved or out for delivery before completion.']);
            }

            $locked->items()->update(['status' => 'delivered']);
            $locked->update(['status' => 'delivered']);

            return $locked->fresh();
        });
    }

    public function reject(Order $order, ?string $reason = null, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $userId): Order {
            $locked = Order::query()->with('items.product')->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === 'delivered') {
                throw ValidationException::withMessages(['status' => 'Delivered orders cannot be rejected.']);
            }

            // Restore previously deducted stock if order was approved or outfordelivery
            if (in_array($locked->status, ['approved', 'outfordelivery'], true)) {
                foreach ($locked->items as $item) {
                    $location = $this->resolveLocation($locked, $item);
                    $siteScoped = $locked->site_id !== null;
                    $hasOut = $siteScoped
                        ? $this->siteStock->hasMovement($item, $item->product_id, 'out', (int) $locked->site_id, $location)
                        : $this->stockLedger->hasReferenceMovement(Order::class, $locked->id, 'out', $item->product_id, $location);
                    $hasIn = $siteScoped
                        ? $this->siteStock->hasMovement($item, $item->product_id, 'in', (int) $locked->site_id, $location)
                        : $this->stockLedger->hasReferenceMovement(Order::class, $locked->id, 'in', $item->product_id, $location);
                    if ($hasOut && ! $hasIn) {
                        if ($siteScoped) {
                            $this->siteStock->change((int) $locked->site_id, $item->product_id, (float) $item->quantity, 'in', $location, $item, $userId, "Order #{$locked->order_number} rejected - stock restored");

                            continue;
                        }

                        $this->stockLedger->adjustStock(
                            productId: $item->product_id,
                            quantity: (float) $item->quantity,
                            adjustmentType: 'in',
                            warehouseId: $item->warehouse_id,
                            siteId: $locked->site_id,
                            notes: "Order #{$locked->order_number} rejected - stock restored",
                            reference: $locked,
                            name: "Order #{$locked->id} - Rejection Restore",
                            location: $location,
                            createdBy: $userId
                        );
                    }
                }
            }

            $locked->items()->update(['status' => 'rejected']);
            $locked->update([
                'status' => 'rejected',
                'rejected_note' => $reason ?? $locked->rejected_note,
            ]);

            return $locked->fresh();
        });
    }

    private function deductItemStock(Order $order, OrderItem $item, ?int $userId): void
    {
        $product = $item->product ?? Product::find($item->product_id);
        if (! $product) {
            return;
        }

        if ($product->store === 'lpo' && ! $item->deduct_stock) {
            return;
        }

        $location = $this->resolveLocation($order, $item);

        // Duplicate-posting guard
        $siteScoped = $order->site_id !== null;
        $duplicate = $siteScoped
            ? $this->siteStock->hasMovement($item, $item->product_id, 'out', (int) $order->site_id, $location)
            : $this->stockLedger->hasReferenceMovement(Order::class, $order->id, 'out', $item->product_id, $location);
        if ($duplicate) {
            return;
        }

        $note = $product->store === 'lpo' && $item->supplier_id
            ? "Order #{$order->id} - LPO Stock Deducted (supplier {$item->supplier_id})"
            : "Order #{$order->order_number} stock deducted";

        if ($siteScoped) {
            $this->siteStock->change((int) $order->site_id, $item->product_id, (float) $item->quantity, 'out', $location, $item, $userId, $note);

            return;
        }

        $this->stockLedger->adjustStock(
            productId: $item->product_id,
            quantity: (float) $item->quantity,
            adjustmentType: 'out',
            warehouseId: $item->warehouse_id,
            siteId: $order->site_id,
            notes: $note,
            reference: $order,
            name: $note,
            location: $location,
            createdBy: $userId
        );
    }

    private function resolveLocation(Order $order, OrderItem $item): string
    {
        if ($item->deduction_store) {
            return $item->deduction_store;
        }

        $productStore = $item->product?->store;
        if ($productStore && $productStore !== 'both') {
            return $productStore === 'lpo' ? 'main' : $productStore;
        }

        return $order->site?->nearby_store ?: 'main';
    }
}
