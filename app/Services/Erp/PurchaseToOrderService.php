<?php

namespace App\Services\Erp;

use App\Models\Company;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PurchaseToOrderService
{
    private const LOCKED_ORDER_STATUSES = ['outfordelivery', 'delivered', 'completed'];

    /**
     * Automatically create or sync a site Order when a Purchase targets a Site.
     */
    public function syncForPurchase(Purchase $purchase): ?Order
    {
        return DB::transaction(function () use ($purchase): ?Order {
            $locked = Purchase::query()->lockForUpdate()->find($purchase->id);
            if (! $locked) {
                return null;
            }

            if ($locked->status === 'cancelled' || empty($locked->site_id)) {
                if ($locked->generated_order_id) {
                    $this->removeOrderForUnlinkedPurchase($locked);
                }

                return null;
            }

            $existingOrder = $this->findLinkedOrder($locked);
            if ($existingOrder instanceof Order) {
                if (in_array((string) $existingOrder->status, self::LOCKED_ORDER_STATUSES, true)) {
                    if ((int) ($locked->generated_order_id ?? 0) !== (int) $existingOrder->id) {
                        $locked->updateQuietly(['generated_order_id' => $existingOrder->id]);
                    }

                    return $existingOrder;
                }

                $order = $this->updateOrderFromPurchase($locked, $existingOrder);
            } else {
                $order = $this->createOrderFromPurchase($locked);
            }

            if ($order instanceof Order) {
                app(OrderInvoiceService::class)->syncForOrder($order);
            }

            return $order;
        });
    }

    /**
     * Detach and remove the converted order before deleting a purchase.
     */
    public function handlePurchaseDeleting(Purchase $purchase): void
    {
        $order = $this->findLinkedOrder($purchase);
        if (! $order instanceof Order) {
            return;
        }

        if (in_array((string) $order->status, self::LOCKED_ORDER_STATUSES, true)) {
            throw new RuntimeException("Cannot delete purchase because its converted order #{$order->order_number} is already {$order->status}.");
        }

        $order->items()->delete();
        $purchase->updateQuietly(['generated_order_id' => null]);
        $order->delete();
    }

    private function findLinkedOrder(Purchase $purchase): ?Order
    {
        if ($purchase->generated_order_id) {
            $byId = Order::query()->find($purchase->generated_order_id);
            if ($byId instanceof Order) {
                return $byId;
            }
        }

        return Order::query()
            ->where('generated_purchase_id', $purchase->id)
            ->orderBy('id')
            ->first();
    }

    private function removeOrderForUnlinkedPurchase(Purchase $purchase): void
    {
        $order = $this->findLinkedOrder($purchase);
        if (! $order instanceof Order) {
            $purchase->updateQuietly(['generated_order_id' => null]);

            return;
        }

        if (in_array((string) $order->status, self::LOCKED_ORDER_STATUSES, true)) {
            return;
        }

        $order->items()->delete();
        $purchase->updateQuietly(['generated_order_id' => null]);
        $order->delete();
    }

    private function createOrderFromPurchase(Purchase $purchase): ?Order
    {
        $prepared = $this->buildOrderPayload($purchase);
        if ($prepared === null) {
            return null;
        }

        $order = Order::create($prepared['order']);
        foreach ($prepared['items'] as $item) {
            OrderItem::create($item + ['order_id' => $order->id]);
        }

        $purchase->updateQuietly(['generated_order_id' => $order->id]);

        return $order;
    }

    private function updateOrderFromPurchase(Purchase $purchase, Order $order): ?Order
    {
        $prepared = $this->buildOrderPayload($purchase);
        if ($prepared === null) {
            $order->items()->delete();
            $purchase->updateQuietly(['generated_order_id' => null]);
            $order->delete();

            return null;
        }

        $attributes = $prepared['order'];
        unset($attributes['order_number'], $attributes['created_by']);
        $order->update($attributes);

        $order->items()->delete();
        foreach ($prepared['items'] as $item) {
            OrderItem::create($item + ['order_id' => $order->id]);
        }

        $purchase->updateQuietly(['generated_order_id' => $order->id]);

        return $order;
    }

    /**
     * @return array{order: array<string, mixed>, items: list<array<string, mixed>>}|null
     */
    private function buildOrderPayload(Purchase $purchase): ?array
    {
        $purchase->loadMissing(['items.product', 'site']);
        if ($purchase->items->isEmpty()) {
            return null;
        }

        $defaultCurrency = Company::query()->whereKey($purchase->company_id)->value('default_currency_code') ?: 'USD';

        $items = [];
        $subtotal = 0.0;

        foreach ($purchase->items as $item) {
            $qty = (float) $item->quantity;
            if ($qty <= 0) {
                continue;
            }

            $stockQty = $item->product ? $item->product->purchaseQtyToStock($qty) : $qty;
            if ($stockQty <= 0) {
                $stockQty = $qty;
            }

            $lineRaw = (float) ($item->line_total ?? ($qty * (float) $item->unit_price));
            $lineAmountDefault = $purchase->toDefaultAmount($lineRaw);
            $unitPriceDefault = $stockQty > 0 ? round($lineAmountDefault / $stockQty, 2) : 0.0;
            $subtotal += $lineAmountDefault;

            $items[] = [
                'tenant_id' => $purchase->tenant_id,
                'company_id' => $purchase->company_id,
                'product_id' => $item->product_id,
                'supplier_id' => $purchase->supplier_id,
                'warehouse_id' => $purchase->warehouse_id,
                'quantity' => round($stockQty, 3),
                'unit_price' => $unitPriceDefault,
                'line_total' => round($lineAmountDefault, 2),
                'deduct_stock' => false,
                'status' => 'approved',
            ];
        }

        if ($items === []) {
            return null;
        }

        $subtotal = round($subtotal, 2);
        $otherCharges = $purchase->toDefaultAmount((float) ($purchase->other_charges ?? 0));
        $vatPercent = (float) ($purchase->vat_percent ?? 0);
        $totalVat = $purchase->toDefaultAmount((float) ($purchase->tax_amount ?? 0));
        $grandTotal = round($subtotal + $otherCharges + $totalVat, 2);

        return [
            'order' => [
                'tenant_id' => $purchase->tenant_id,
                'company_id' => $purchase->company_id,
                'order_number' => 'ORD-'.strtoupper(Str::random(8)),
                'site_id' => $purchase->site_id,
                'customer_id' => $purchase->site?->customer_id,
                'generated_purchase_id' => $purchase->id,
                'expected_delivery_date' => $purchase->purchase_date,
                'status' => 'approved',
                'priority' => 'normal',
                'is_lpo' => false,
                'is_custom_product' => false,
                'subtotal' => $subtotal,
                'other_charges' => $otherCharges,
                'other_charges_note' => $purchase->other_charges_note,
                'vat_percent' => $vatPercent,
                'total_vat' => $totalVat,
                'grand_total' => $grandTotal,
                'currency' => $defaultCurrency,
                'exchange_rate' => 1.000000,
                'base_currency_code' => $defaultCurrency,
                'base_currency_amount' => $grandTotal,
                'note' => "Auto-generated from Purchase #{$purchase->reference_no}",
                'created_by' => $purchase->created_by,
            ],
            'items' => $items,
        ];
    }
}
