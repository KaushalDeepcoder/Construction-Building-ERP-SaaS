<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\PartyLedgerEntry;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Services\CompanyContext;
use Illuminate\Support\Collection;

/**
 * Single source of truth for customer receivables and supplier payables (company base currency).
 *
 * Customer: opening + site orders + standalone invoices − receipts ± sales notes.
 * Supplier: opening + purchase bills − payments − purchase returns ± purchase notes.
 * Invoices generated from an order are print documents only; the order carries the receivable.
 */
class PartyLedgerService
{
    public const NON_BILLABLE_ORDER_STATUSES = ['cancelled', 'rejected', 'draft'];

    public const NON_PAYABLE_PURCHASE_STATUSES = ['cancelled', 'draft'];

    /** Same-day ordering: documents first, then adjustments, then money. */
    private const SORT_PRIORITY = [
        'order' => 0,
        'sales_invoice' => 0,
        'product_purchase' => 0,
        'party_ledger_entry' => 1,
        'purchase_return' => 1,
        'finance_payment' => 2,
        'erp_payment' => 2,
    ];

    /**
     * @return array{opening: float, entries: Collection<int, array<string, mixed>>, total_debit: float, total_credit: float, closing: float}
     */
    public function customerStatement(Customer $customer, ?string $from = null, ?string $to = null): array
    {
        return $this->statement(
            $this->customerEntries($customer),
            (float) ($customer->opening_balance ?? 0),
            $from,
            $to,
            fn (array $row): float => $row['debit'] - $row['credit']
        );
    }

    /**
     * Supplier rows use credit = bill (payable up), debit = payment (payable down).
     *
     * @return array{opening: float, entries: Collection<int, array<string, mixed>>, total_debit: float, total_credit: float, closing: float}
     */
    public function supplierStatement(Supplier $supplier, ?string $from = null, ?string $to = null): array
    {
        return $this->statement(
            $this->supplierEntries($supplier),
            (float) ($supplier->opening_balance ?? 0),
            $from,
            $to,
            fn (array $row): float => $row['credit'] - $row['debit']
        );
    }

    public function customerBalance(Customer $customer): float
    {
        return $this->customerStatement($customer)['closing'];
    }

    public function supplierBalance(Supplier $supplier): float
    {
        return $this->supplierStatement($supplier)['closing'];
    }

    /**
     * Recompute the cached `current_balance` column from the ledger (no model events fired).
     */
    public function refreshCustomer(?int $customerId): void
    {
        $customer = $customerId ? Customer::query()->withoutGlobalScopes()->find($customerId) : null;
        if ($customer) {
            Customer::query()->withoutGlobalScopes()->whereKey($customer->id)
                ->update(['current_balance' => $this->withCompanyOf($customer, fn () => $this->customerBalance($customer))]);
        }
    }

    public function refreshSupplier(?int $supplierId): void
    {
        $supplier = $supplierId ? Supplier::query()->withoutGlobalScopes()->find($supplierId) : null;
        if ($supplier) {
            Supplier::query()->withoutGlobalScopes()->whereKey($supplier->id)
                ->update(['current_balance' => $this->withCompanyOf($supplier, fn () => $this->supplierBalance($supplier))]);
        }
    }

    /**
     * Ledger queries must see the party's own company even when called from console/jobs.
     */
    private function withCompanyOf(Customer|Supplier $party, callable $callback): float
    {
        if (! $party->company_id) {
            return (float) $callback();
        }

        return (float) app(CompanyContext::class)->runFor((int) $party->company_id, $callback);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function customerEntries(Customer $customer): Collection
    {
        $rows = collect();

        Order::query()
            ->where('customer_id', $customer->id)
            ->where('is_lpo', false)
            ->whereNotIn('status', self::NON_BILLABLE_ORDER_STATUSES)
            ->get()
            ->each(function (Order $order) use ($rows): void {
                $amount = $order->toDefaultAmount((float) $order->grand_total);
                if ($amount <= 0) {
                    return;
                }
                $rows->push($this->row(
                    $order->created_at?->toDateString(),
                    'Order'.($order->currency ? " ({$order->currency})" : ''),
                    $order->order_number ?: ('#'.$order->id),
                    $amount,
                    0.0,
                    'order',
                    (int) $order->id
                ));
            });

        SalesInvoice::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'confirmed')
            ->whereNull('site_order_id')
            ->get()
            ->each(fn (SalesInvoice $invoice) => $rows->push($this->row(
                $invoice->invoice_date?->toDateString(),
                'Invoice',
                (string) $invoice->number,
                $invoice->billedAmount(),
                0.0,
                'sales_invoice',
                (int) $invoice->id
            )));

        FinancePayment::query()
            ->where('kind', FinancePayment::KIND_CUSTOMER_RECEIPT)
            ->where('status', FinancePayment::STATUS_CONFIRMED)
            ->where('customer_id', $customer->id)
            ->get()
            ->each(fn (FinancePayment $payment) => $rows->push($this->row(
                $payment->payment_date?->toDateString(),
                'Receipt ('.ucfirst(str_replace('_', ' ', (string) $payment->method)).')',
                (string) $payment->number,
                0.0,
                $payment->settledAmount(),
                'finance_payment',
                (int) $payment->id
            )));

        ErpPayment::query()
            ->where('party_type', 'customer')
            ->where('customer_id', $customer->id)
            ->get()
            ->each(fn (ErpPayment $payment) => $rows->push($this->row(
                $payment->payment_date?->toDateString(),
                'Receipt (legacy, unallocated)',
                (string) $payment->reference_no,
                0.0,
                round((float) $payment->amount, 2),
                'erp_payment',
                (int) $payment->id
            )));

        $this->partyNotes('customer', (int) $customer->id, $rows);

        return $rows;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function supplierEntries(Supplier $supplier): Collection
    {
        $rows = collect();

        Purchase::query()
            ->where('supplier_id', $supplier->id)
            ->whereNotIn('status', self::NON_PAYABLE_PURCHASE_STATUSES)
            ->get()
            ->each(fn (Purchase $purchase) => $rows->push($this->row(
                $purchase->purchase_date?->toDateString(),
                'Purchase'.($purchase->currency ? " ({$purchase->currency})" : ''),
                (string) $purchase->reference_no,
                0.0,
                $purchase->toDefaultAmount((float) $purchase->total_amount),
                'product_purchase',
                (int) $purchase->id
            )));

        FinancePayment::query()
            ->where('kind', FinancePayment::KIND_SUPPLIER_PAYMENT)
            ->where('status', FinancePayment::STATUS_CONFIRMED)
            ->where('supplier_id', $supplier->id)
            ->get()
            ->each(fn (FinancePayment $payment) => $rows->push($this->row(
                $payment->payment_date?->toDateString(),
                'Payment ('.ucfirst(str_replace('_', ' ', (string) $payment->method)).')',
                (string) $payment->number,
                $payment->settledAmount(),
                0.0,
                'finance_payment',
                (int) $payment->id
            )));

        ErpPayment::query()
            ->where('party_type', 'supplier')
            ->where('supplier_id', $supplier->id)
            ->get()
            ->each(fn (ErpPayment $payment) => $rows->push($this->row(
                $payment->payment_date?->toDateString(),
                'Payment (legacy, unallocated)',
                (string) $payment->reference_no,
                round((float) $payment->amount, 2),
                0.0,
                'erp_payment',
                (int) $payment->id
            )));

        PurchaseReturn::query()
            ->where('supplier_id', $supplier->id)
            ->get()
            ->each(fn (PurchaseReturn $return) => $rows->push($this->row(
                $return->return_date?->toDateString(),
                'Purchase Return',
                (string) $return->reference_no,
                round((float) $return->total_amount, 2),
                0.0,
                'purchase_return',
                (int) $return->id
            )));

        $this->partyNotes('supplier', (int) $supplier->id, $rows);

        return $rows;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function partyNotes(string $partyType, int $partyId, Collection $rows): void
    {
        PartyLedgerEntry::query()
            ->where('party_type', $partyType)
            ->where('party_id', $partyId)
            ->get()
            ->each(fn (PartyLedgerEntry $entry) => $rows->push($this->row(
                $entry->entry_date?->toDateString(),
                'Credit/Debit Note',
                (string) $entry->reference,
                round((float) $entry->debit, 2),
                round((float) $entry->credit, 2),
                'party_ledger_entry',
                (int) $entry->id
            )));
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>): float  $movement  Signed effect of a row on the party balance.
     * @return array{opening: float, entries: Collection<int, array<string, mixed>>, total_debit: float, total_credit: float, closing: float}
     */
    private function statement(Collection $rows, float $openingBalance, ?string $from, ?string $to, callable $movement): array
    {
        $sorted = $rows->sortBy([['date', 'asc'], ['sort_key', 'asc']])->values();

        $opening = round($openingBalance, 2);
        foreach ($sorted as $row) {
            if ($from && $row['date'] < $from) {
                $opening = round($opening + $movement($row), 2);
            }
        }

        $running = $opening;
        $entries = $sorted
            ->filter(fn (array $row): bool => (! $from || $row['date'] >= $from) && (! $to || $row['date'] <= $to))
            ->values()
            ->map(function (array $row) use (&$running, $movement): array {
                $running = round($running + $movement($row), 2);
                $row['balance'] = $running;

                return $row;
            });

        return [
            'opening' => $opening,
            'entries' => $entries,
            'total_debit' => round((float) $entries->sum('debit'), 2),
            'total_credit' => round((float) $entries->sum('credit'), 2),
            'closing' => $running,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(?string $date, string $type, string $reference, float $debit, float $credit, string $sourceType, int $sourceId): array
    {
        $date = $date ?: '1970-01-01';

        return [
            'date' => $date,
            'type' => $type,
            'reference' => $reference,
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'sort_key' => sprintf('%d-%s-%010d', self::SORT_PRIORITY[$sourceType] ?? 9, $sourceType, $sourceId),
        ];
    }
}
