<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\PartyLedgerEntry;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Services\Erp\PartyLedgerService;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps customers.current_balance / suppliers.current_balance equal to the party ledger
 * whenever a document that feeds the ledger is created, changed, or removed.
 */
class PartyBalanceObserver
{
    public function __construct(private readonly PartyLedgerService $ledger) {}

    public function saved(Model $model): void
    {
        $this->refresh($model);
    }

    public function deleted(Model $model): void
    {
        $this->refresh($model);
    }

    public function restored(Model $model): void
    {
        $this->refresh($model);
    }

    private function refresh(Model $model): void
    {
        if ($model instanceof Customer) {
            if ($model->wasRecentlyCreated || $model->wasChanged('opening_balance')) {
                $this->ledger->refreshCustomer((int) $model->id);
            }

            return;
        }

        if ($model instanceof Supplier) {
            if ($model->wasRecentlyCreated || $model->wasChanged('opening_balance')) {
                $this->ledger->refreshSupplier((int) $model->id);
            }

            return;
        }

        foreach ($this->partyIds($model, 'customer_id', $this->isCustomerDocument($model)) as $id) {
            $this->ledger->refreshCustomer($id);
        }
        foreach ($this->partyIds($model, 'supplier_id', $this->isSupplierDocument($model)) as $id) {
            $this->ledger->refreshSupplier($id);
        }
        if ($model instanceof PartyLedgerEntry) {
            $model->party_type === 'customer'
                ? $this->ledger->refreshCustomer((int) $model->party_id)
                : $this->ledger->refreshSupplier((int) $model->party_id);
        }
    }

    private function isCustomerDocument(Model $model): bool
    {
        return $model instanceof Order
            || $model instanceof SalesInvoice
            || ($model instanceof FinancePayment && $model->kind === FinancePayment::KIND_CUSTOMER_RECEIPT)
            || ($model instanceof ErpPayment && $model->party_type === 'customer');
    }

    private function isSupplierDocument(Model $model): bool
    {
        return $model instanceof Purchase
            || $model instanceof PurchaseReturn
            || ($model instanceof FinancePayment && $model->kind === FinancePayment::KIND_SUPPLIER_PAYMENT)
            || ($model instanceof ErpPayment && $model->party_type === 'supplier');
    }

    /**
     * Current and previous party (a document can move from one party to another).
     *
     * @return list<int>
     */
    private function partyIds(Model $model, string $column, bool $applies): array
    {
        if (! $applies) {
            return [];
        }

        return collect([$model->getAttribute($column), $model->getPrevious()[$column] ?? null])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
