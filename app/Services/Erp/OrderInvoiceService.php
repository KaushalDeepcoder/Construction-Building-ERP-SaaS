<?php

namespace App\Services\Erp;

use App\Enums\SalesInvoiceStatus;
use App\Models\Order;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

class OrderInvoiceService
{
    /**
     * @return array{total: float, already_invoiced: float, remaining: float, fully_invoiced: bool}
     */
    public function invoiceSummary(Order $order, ?int $exceptInvoiceId = null): array
    {
        $total = round((float) ($order->grand_total ?? 0), 2);
        $remaining = $this->remaining($order, $exceptInvoiceId);
        $already = max(0.0, round($total - $remaining, 2));

        return [
            'total' => $total,
            'already_invoiced' => $already,
            'remaining' => $remaining,
            'fully_invoiced' => $remaining <= 0.009,
        ];
    }

    public function remaining(Order $order, ?int $exceptInvoiceId = null): float
    {
        $invoiced = SalesInvoice::query()
            ->where('tenant_id', $order->tenant_id)
            ->where('site_order_id', $order->id)
            ->when($exceptInvoiceId !== null, fn ($q) => $q->whereKeyNot($exceptInvoiceId))
            ->get(['invoice_amount', 'grand_total'])
            ->sum(fn (SalesInvoice $invoice): float => $invoice->billedAmount());

        return max(0.0, round((float) ($order->grand_total ?? 0) - $invoiced, 2));
    }

    public function syncForOrder(Order $order): ?SalesInvoice
    {
        if (! $this->isOrderEligible($order)) {
            return null;
        }

        return DB::transaction(function () use ($order): ?SalesInvoice {
            $lockedOrder = Order::query()
                ->with(['items.product.unit'])
                ->lockForUpdate()
                ->find($order->id);

            if (! $lockedOrder || ! $this->isOrderEligible($lockedOrder)) {
                return null;
            }

            $orderTotal = round((float) ($lockedOrder->grand_total ?? 0), 2);
            $autoNumber = 'INV-ORD'.$lockedOrder->id;

            $existingInvoices = SalesInvoice::query()
                ->where('tenant_id', $lockedOrder->tenant_id)
                ->where('site_order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $autoInvoice = $existingInvoices->first(
                fn (SalesInvoice $inv): bool => $inv->number === $autoNumber
            );

            $manualInvoiced = round(
                $existingInvoices
                    ->reject(fn (SalesInvoice $inv): bool => $autoInvoice && $inv->id === $autoInvoice->id)
                    ->sum(fn (SalesInvoice $inv): float => $inv->billedAmount()),
                2
            );

            $remainingForAuto = max(0.0, round($orderTotal - $manualInvoiced, 2));

            if (! $autoInvoice && $remainingForAuto <= 0.009) {
                return null;
            }

            $hasManualPartials = $manualInvoiced > 0.009;
            $invoiceTotal = $hasManualPartials ? $remainingForAuto : $orderTotal;
            $subtotal = $hasManualPartials
                ? $remainingForAuto
                : round((float) ($lockedOrder->subtotal ?? $orderTotal), 2);
            $totalVat = $hasManualPartials
                ? 0.0
                : round((float) ($lockedOrder->total_vat ?? 0), 2);

            $payload = [
                'tenant_id' => $lockedOrder->tenant_id,
                'company_id' => $lockedOrder->company_id,
                'customer_id' => $lockedOrder->customer_id,
                'site_order_id' => $lockedOrder->id,
                'invoice_date' => $lockedOrder->created_at?->toDateString() ?? now()->toDateString(),
                'invoice_amount' => $invoiceTotal,
                'subtotal' => $subtotal,
                'total_discount' => 0.00,
                'total_vat' => $totalVat,
                'grand_total' => $invoiceTotal,
                'notes' => 'Invoice for '.($lockedOrder->order_number ?: ('ORD'.$lockedOrder->id)),
            ];

            if ($autoInvoice) {
                $autoInvoice->update($payload);
                $this->syncAutoInvoiceItems($autoInvoice, $lockedOrder, $invoiceTotal, $hasManualPartials);

                return $autoInvoice->fresh(['items', 'order', 'customer']);
            }

            $autoInvoice = SalesInvoice::query()->create($payload + [
                'number' => $autoNumber,
                'status' => SalesInvoiceStatus::Confirmed->value,
                'confirmed_at' => now(),
                'created_by' => auth()->id() ?? $lockedOrder->created_by,
            ]);

            $this->syncAutoInvoiceItems($autoInvoice, $lockedOrder, $invoiceTotal, $hasManualPartials);

            return $autoInvoice->fresh(['items', 'order', 'customer']);
        });
    }

    private function isOrderEligible(Order $order): bool
    {
        if ($order->is_lpo || ! $order->customer_id) {
            return false;
        }

        if (round((float) ($order->grand_total ?? 0), 2) <= 0.009) {
            return false;
        }

        $status = strtolower(trim((string) $order->status));

        return ! in_array($status, ['cancelled', 'rejected'], true);
    }

    private function syncAutoInvoiceItems(
        SalesInvoice $invoice,
        Order $order,
        float $invoiceTotal,
        bool $isRemainingOnly
    ): void {
        $invoice->items()->delete();

        if (! $isRemainingOnly && $order->items->isNotEmpty()) {
            $vatPercent = (float) ($order->vat_percent ?? 0);

            foreach ($order->items->values() as $index => $item) {
                $qty = (float) $item->quantity;
                $unitPrice = (float) $item->unit_price;
                $lineSubtotal = round((float) ($item->line_total ?? ($qty * $unitPrice)), 2);
                $vatAmount = round($lineSubtotal * ($vatPercent / 100), 2);
                $lineTotal = round($lineSubtotal + $vatAmount, 2);
                $product = $item->product;

                $invoice->items()->create([
                    'tenant_id' => $invoice->tenant_id,
                    'company_id' => $invoice->company_id,
                    'product_id' => $item->product_id,
                    'sort_order' => $index,
                    'description' => (string) ($product?->name ?? 'Item'),
                    'unit' => $product?->unit?->short_name ?? $product?->unit?->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount' => 0.00,
                    'line_subtotal' => $lineSubtotal,
                    'vat_percent' => $vatPercent,
                    'vat_amount' => $vatAmount,
                    'line_total' => $lineTotal,
                ]);
            }

            if ((float) ($order->other_charges ?? 0) > 0) {
                $other = round((float) $order->other_charges, 2);
                $invoice->items()->create([
                    'tenant_id' => $invoice->tenant_id,
                    'company_id' => $invoice->company_id,
                    'product_id' => null,
                    'sort_order' => $order->items->count(),
                    'description' => $order->other_charges_note ? 'Other Charges: '.$order->other_charges_note : 'Other Charges',
                    'unit' => null,
                    'quantity' => 1,
                    'unit_price' => $other,
                    'discount' => 0.00,
                    'line_subtotal' => $other,
                    'vat_percent' => 0.00,
                    'vat_amount' => 0.00,
                    'line_total' => $other,
                ]);
            }

            return;
        }

        $invoice->items()->create([
            'tenant_id' => $invoice->tenant_id,
            'company_id' => $invoice->company_id,
            'product_id' => null,
            'sort_order' => 0,
            'description' => 'Remaining balance against '.($order->order_number ?: ('ORD'.$order->id)),
            'unit' => null,
            'quantity' => 1,
            'unit_price' => $invoiceTotal,
            'discount' => 0.00,
            'line_subtotal' => $invoiceTotal,
            'vat_percent' => 0.00,
            'vat_amount' => 0.00,
            'line_total' => $invoiceTotal,
        ]);
    }
}
