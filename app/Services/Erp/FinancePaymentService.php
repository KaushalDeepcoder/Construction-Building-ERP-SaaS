<?php

namespace App\Services\Erp;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\DocumentNumberSequence;
use App\Models\FinancePayment;
use App\Models\InvoiceSettlement;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer receipts and supplier payments.
 * Draft → confirm. Only confirmed payments settle documents, move bank/cash, and post journals.
 */
class FinancePaymentService
{
    public const METHODS_BANK = ['bank', 'cheque', 'phone', 'card', 'transfer'];

    public const METHODS_CASH = ['cash', 'cash_in_hand'];

    public function __construct(
        private readonly CashInHandService $cashInHand,
        private readonly JournalPostingService $journals
    ) {}

    public function nextNumber(string $kind, string $date): string
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();
        $year = date('Y', strtotime($date));

        $prefix = match ($kind) {
            FinancePayment::KIND_CUSTOMER_RECEIPT => 'RCPT',
            FinancePayment::KIND_SUPPLIER_PAYMENT => 'SPAY',
            FinancePayment::KIND_EXPENSE_PAYMENT => 'EPAY',
            default => 'PAY',
        };

        $seq = DocumentNumberSequence::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->where('document_type', $kind)
            ->where('financial_year', $year)
            ->lockForUpdate()
            ->first();

        if (! $seq) {
            $seq = DocumentNumberSequence::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'document_type' => $kind,
                'prefix' => $prefix,
                'financial_year' => $year,
                'last_number' => 0,
            ]);
        }

        $seq->increment('last_number');

        return sprintf('%s/%s/%04d', $prefix, $year, $seq->last_number);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(string $kind, array $data, ?FinancePayment $existing = null, ?int $userId = null): FinancePayment
    {
        return DB::transaction(function () use ($kind, $data, $existing, $userId): FinancePayment {
            $payment = $existing
                ? FinancePayment::query()->lockForUpdate()->findOrFail($existing->id)
                : new FinancePayment;

            if ($payment->exists && ($payment->kind !== $kind || $payment->isConfirmed())) {
                throw ValidationException::withMessages(['status' => 'A confirmed payment cannot be changed.']);
            }

            $values = $this->validated($kind, $data);
            $payment->fill($values);
            $payment->kind = $kind;

            if (! $payment->exists) {
                $payment->status = FinancePayment::STATUS_DRAFT;
                $payment->number = $this->nextNumber($kind, (string) $values['payment_date']);
                $payment->created_by = $userId;
                $payment->tenant_id = app(TenantContext::class)->getTenantId();
                $payment->company_id = app(CompanyContext::class)->getCompanyId();
            }

            $payment->save();

            return $payment->fresh();
        });
    }

    public function confirm(FinancePayment $payment, ?int $userId = null): FinancePayment
    {
        return DB::transaction(function () use ($payment, $userId): FinancePayment {
            $locked = FinancePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->isConfirmed()) {
                return $locked;
            }

            $this->validated($locked->kind, $locked->only([
                'payment_date', 'method', 'amount', 'reference', 'notes',
                'bank_account_id', 'cash_in_hand_id',
                'withholding_vat_rate', 'withholding_vat_amount',
                'withholding_tax_rate', 'withholding_tax_amount',
                'customer_id', 'supplier_id', 'order_id', 'sales_invoice_id', 'product_purchase_id',
            ]));

            $this->assertWithinOutstanding($locked);

            $cashAmount = (float) $locked->amount;
            if ($cashAmount > 0.009) {
                if ($locked->usesCashInHand() && $locked->cash_in_hand_id) {
                    $holder = CashInHand::query()->lockForUpdate()->findOrFail($locked->cash_in_hand_id);
                    $type = $locked->kind === FinancePayment::KIND_CUSTOMER_RECEIPT ? 'in' : 'out';
                    $this->cashInHand->record(
                        $holder,
                        $type,
                        $cashAmount,
                        $locked->payment_date->toDateString(),
                        null,
                        $locked->id,
                        "Payment {$locked->number}",
                        $userId
                    );
                } elseif ($locked->bank_account_id) {
                    $bank = BankAccount::query()->lockForUpdate()->findOrFail($locked->bank_account_id);
                    $delta = $locked->kind === FinancePayment::KIND_CUSTOMER_RECEIPT
                        ? $cashAmount
                        : -$cashAmount;
                    $bank->update(['current_balance' => round((float) $bank->current_balance + $delta, 2)]);
                }
            }

            if ($source = $this->resolveSettlementSource($locked)) {
                InvoiceSettlement::create([
                    'tenant_id' => $locked->tenant_id,
                    'company_id' => $locked->company_id,
                    'kind' => InvoiceSettlement::KIND_RECEIPT,
                    'source_type' => $source['type'],
                    'source_id' => $source['id'],
                    'finance_payment_id' => $locked->id,
                    'amount' => $locked->settledAmount(),
                    'settled_on' => $locked->payment_date->toDateString(),
                ]);
            }

            $locked->update([
                'status' => FinancePayment::STATUS_CONFIRMED,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            $this->journals->forFinancePayment($locked->fresh());

            return $locked->fresh();
        });
    }

    /**
     * Pay a purchase bill immediately (used by "pay now" on the purchase form). Amount is in base currency.
     */
    public function paySupplierBill(
        Purchase $purchase,
        float $amount,
        string $method,
        ?int $bankAccountId,
        ?int $cashInHandId,
        ?string $reference,
        ?int $userId
    ): FinancePayment {
        return DB::transaction(function () use ($purchase, $amount, $method, $bankAccountId, $cashInHandId, $reference, $userId): FinancePayment {
            $payment = $this->save(FinancePayment::KIND_SUPPLIER_PAYMENT, [
                'payment_date' => $purchase->purchase_date->toDateString(),
                'method' => $method,
                'amount' => $amount,
                'reference' => $reference,
                'notes' => "Paid with purchase {$purchase->reference_no}",
                'bank_account_id' => $bankAccountId,
                'cash_in_hand_id' => $cashInHandId,
                'supplier_id' => $purchase->supplier_id,
                'product_purchase_id' => $purchase->id,
            ], null, $userId);

            return $this->confirm($payment, $userId);
        });
    }

    public function delete(FinancePayment $payment): void
    {
        if ($payment->isConfirmed()) {
            throw ValidationException::withMessages(['status' => 'A confirmed payment cannot be deleted.']);
        }

        $payment->delete();
    }

    /**
     * Outstanding amount on a document (total − prior settlements).
     */
    public function outstandingFor(string $sourceType, int $sourceId): float
    {
        $docTotal = $this->documentTotal($sourceType, $sourceId);
        if ($docTotal <= 0) {
            return 0.0;
        }

        $settled = (float) InvoiceSettlement::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->sum('amount');

        return max(0.0, round($docTotal - $settled, 2));
    }

    /**
     * Open receivable documents for a customer (order / confirmed invoice with outstanding > 0).
     *
     * @param  list<int>|null  $siteIds  null = all sites (company admin)
     * @return array{orders: list<array<string, mixed>>, invoices: list<array<string, mixed>>}
     */
    public function openCustomerDocuments(int $customerId, ?array $siteIds = null): array
    {
        $orders = Order::query()
            ->where('customer_id', $customerId)
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->where('is_lpo', false)
            ->whereNotIn('status', PartyLedgerService::NON_BILLABLE_ORDER_STATUSES)
            ->where('grand_total', '>', 0)
            ->orderByDesc('id')
            ->get()
            ->map(function (Order $order): ?array {
                $outstanding = $this->outstandingFor('order', (int) $order->id);
                if ($outstanding <= 0.009) {
                    return null;
                }

                return [
                    'id' => $order->id,
                    'label' => ($order->order_number ?? ('#'.$order->id)).' — outstanding '.$outstanding,
                    'outstanding' => $outstanding,
                    'number' => $order->order_number,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $invoices = SalesInvoice::query()
            ->where('customer_id', $customerId)
            ->where('status', 'confirmed')
            ->whereNull('site_order_id')
            ->where(function ($q): void {
                $q->where('grand_total', '>', 0)->orWhere('invoice_amount', '>', 0);
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (SalesInvoice $invoice): ?array {
                $outstanding = $this->outstandingFor('sales_invoice', (int) $invoice->id);
                if ($outstanding <= 0.009) {
                    return null;
                }

                return [
                    'id' => $invoice->id,
                    'label' => ($invoice->number ?? ('#'.$invoice->id)).' — outstanding '.$outstanding,
                    'outstanding' => $outstanding,
                    'number' => $invoice->number,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return ['orders' => $orders, 'invoices' => $invoices];
    }

    /**
     * Open purchase bills for a supplier with outstanding > 0.
     *
     * @return list<array<string, mixed>>
     */
    public function openSupplierDocuments(int $supplierId, ?array $siteIds = null): array
    {
        return Purchase::query()
            ->where('supplier_id', $supplierId)
            ->when($siteIds !== null, fn ($q) => $q->where(fn ($s) => $s->whereIn('site_id', $siteIds)->orWhereNull('site_id')))
            ->whereNotIn('status', PartyLedgerService::NON_PAYABLE_PURCHASE_STATUSES)
            ->where('total_amount', '>', 0)
            ->orderByDesc('id')
            ->get()
            ->map(function (Purchase $purchase): ?array {
                $outstanding = $this->outstandingFor('product_purchase', (int) $purchase->id);
                if ($outstanding <= 0.009) {
                    return null;
                }

                return [
                    'id' => $purchase->id,
                    'label' => ($purchase->reference_no ?? ('#'.$purchase->id)).' — outstanding '.$outstanding,
                    'outstanding' => $outstanding,
                    'number' => $purchase->reference_no,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validated(string $kind, array $data): array
    {
        $methods = array_merge(self::METHODS_BANK, self::METHODS_CASH);
        $rules = [
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:'.implode(',', $methods)],
            'amount' => ['required', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'bank_account_id' => ['nullable', 'integer'],
            'cash_in_hand_id' => ['nullable', 'integer'],
            'withholding_vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding_vat_amount' => ['nullable', 'numeric', 'min:0'],
            'withholding_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding_tax_amount' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($kind === FinancePayment::KIND_CUSTOMER_RECEIPT) {
            $rules += [
                'customer_id' => ['required', 'integer'],
                'order_id' => ['nullable', 'integer'],
                'sales_invoice_id' => ['nullable', 'integer'],
            ];
        } elseif ($kind === FinancePayment::KIND_SUPPLIER_PAYMENT) {
            $rules += [
                'supplier_id' => ['required', 'integer'],
                'product_purchase_id' => ['required', 'integer'],
            ];
        }

        $values = validator($data, $rules, [
            'product_purchase_id.required' => 'Select the purchase bill.',
            'customer_id.required' => 'Select a customer.',
            'supplier_id.required' => 'Select a supplier.',
        ])->validate();

        $values['amount'] = round((float) $values['amount'], 2);
        $values['withholding_vat_amount'] = round((float) ($values['withholding_vat_amount'] ?? 0), 2);
        $values['withholding_tax_amount'] = round((float) ($values['withholding_tax_amount'] ?? 0), 2);
        $values['withholding_vat_rate'] = round((float) ($values['withholding_vat_rate'] ?? 0), 2);
        $values['withholding_tax_rate'] = round((float) ($values['withholding_tax_rate'] ?? 0), 2);

        if ($kind !== FinancePayment::KIND_CUSTOMER_RECEIPT) {
            $values['withholding_tax_amount'] = 0;
            $values['withholding_tax_rate'] = 0;
        }
        if (! in_array($kind, [FinancePayment::KIND_CUSTOMER_RECEIPT, FinancePayment::KIND_SUPPLIER_PAYMENT], true)) {
            $values['withholding_vat_amount'] = 0;
            $values['withholding_vat_rate'] = 0;
        }

        if ($values['amount'] + $values['withholding_vat_amount'] + $values['withholding_tax_amount'] <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount greater than zero (cash and/or withholding).']);
        }

        if ($kind === FinancePayment::KIND_CUSTOMER_RECEIPT) {
            $hasOrder = ! empty($values['order_id']);
            $hasInvoice = ! empty($values['sales_invoice_id']);
            if ($hasOrder && $hasInvoice) {
                throw ValidationException::withMessages(['order_id' => 'Select either an order or a sales invoice, not both.']);
            }
            if ($hasOrder) {
                $values['sales_invoice_id'] = null;
                $this->assertOrderReceivable((int) $values['order_id'], (int) $values['customer_id']);
                $values['site_id'] = Order::query()->whereKey($values['order_id'])->value('site_id');
            } elseif ($hasInvoice) {
                $values['order_id'] = null;
                $this->assertInvoiceReceivable((int) $values['sales_invoice_id'], (int) $values['customer_id']);
                $values['site_id'] = null;
            } else {
                throw ValidationException::withMessages(['order_id' => 'Select an order or sales invoice.']);
            }
            $values['supplier_id'] = null;
            $values['product_purchase_id'] = null;
        } elseif ($kind === FinancePayment::KIND_SUPPLIER_PAYMENT) {
            $this->assertPurchasePayable((int) $values['product_purchase_id'], (int) $values['supplier_id']);
            $values['site_id'] = Purchase::query()->whereKey($values['product_purchase_id'])->value('site_id');
            $values['customer_id'] = null;
            $values['order_id'] = null;
            $values['sales_invoice_id'] = null;
        }

        $method = (string) $values['method'];
        if (in_array($method, self::METHODS_CASH, true)) {
            $holder = empty($values['cash_in_hand_id'])
                ? null
                : CashInHand::query()->where('is_active', true)->find($values['cash_in_hand_id']);
            if (! $holder) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'Select the cash in-hand holder for this payment.']);
            }
            if (! empty($values['site_id']) && $holder->site_id && (int) $holder->site_id !== (int) $values['site_id']) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'This cash holder belongs to a different site than the document.']);
            }
            $values['bank_account_id'] = null;
            $values['method'] = 'cash';
        } else {
            if (empty($values['bank_account_id']) || ! BankAccount::query()->whereKey($values['bank_account_id'])->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['bank_account_id' => 'Select the bank account the money moves through.']);
            }
            $values['cash_in_hand_id'] = null;
            if ($method === 'transfer' || $method === 'card') {
                $values['method'] = $method === 'card' ? 'cheque' : 'bank';
            }
        }

        if ($values['withholding_vat_amount'] > 0 && empty($values['withholding_vat_status'])) {
            $values['withholding_vat_status'] = 'pending';
        }
        if ($values['withholding_tax_amount'] > 0 && empty($values['withholding_tax_status'])) {
            $values['withholding_tax_status'] = 'pending';
        }

        return $values;
    }

    private function assertOrderReceivable(int $orderId, int $customerId): void
    {
        $order = Order::query()->find($orderId);
        if (! $order || (int) $order->customer_id !== $customerId) {
            throw ValidationException::withMessages(['order_id' => 'Select an order of this customer.']);
        }
        if ($order->is_lpo) {
            throw ValidationException::withMessages(['order_id' => 'LPO orders cannot receive customer payments.']);
        }
        if (in_array($order->status, PartyLedgerService::NON_BILLABLE_ORDER_STATUSES, true)) {
            throw ValidationException::withMessages(['order_id' => 'Cannot allocate payment to a draft, cancelled, or rejected order.']);
        }
        if ((float) ($order->grand_total ?? 0) <= 0) {
            throw ValidationException::withMessages(['order_id' => 'Order has no payable amount.']);
        }
    }

    private function assertInvoiceReceivable(int $invoiceId, int $customerId): void
    {
        $invoice = SalesInvoice::query()->find($invoiceId);
        if (! $invoice || (int) $invoice->customer_id !== $customerId) {
            throw ValidationException::withMessages(['sales_invoice_id' => 'Select a sales invoice of this customer.']);
        }
        if ($invoice->site_order_id) {
            throw ValidationException::withMessages(['sales_invoice_id' => 'This invoice was generated from an order. Record the payment against the order instead.']);
        }
        if (in_array($invoice->status, ['draft', 'cancelled', 'rejected'], true)) {
            throw ValidationException::withMessages(['sales_invoice_id' => 'Cannot allocate payment to a draft, cancelled, or rejected invoice.']);
        }
        if ($invoice->billedAmount() <= 0) {
            throw ValidationException::withMessages(['sales_invoice_id' => 'Invoice has no payable amount.']);
        }
    }

    private function assertPurchasePayable(int $purchaseId, int $supplierId): void
    {
        $purchase = Purchase::query()->find($purchaseId);
        if (! $purchase || (int) $purchase->supplier_id !== $supplierId) {
            throw ValidationException::withMessages(['product_purchase_id' => 'Select a purchase bill of this supplier.']);
        }
        if (in_array($purchase->status, PartyLedgerService::NON_PAYABLE_PURCHASE_STATUSES, true)) {
            throw ValidationException::withMessages(['product_purchase_id' => 'Cannot pay a draft or cancelled purchase bill.']);
        }
        if ((float) ($purchase->total_amount ?? 0) <= 0) {
            throw ValidationException::withMessages(['product_purchase_id' => 'Purchase bill has no payable amount.']);
        }
    }

    private function assertWithinOutstanding(FinancePayment $payment): void
    {
        $source = $this->resolveSettlementSource($payment);
        if (! $source) {
            return;
        }

        InvoiceSettlement::query()
            ->where('source_type', $source['type'])
            ->where('source_id', $source['id'])
            ->lockForUpdate()
            ->get();

        $outstanding = $this->outstandingFor($source['type'], $source['id']);
        if (($payment->settledAmount() - $outstanding) > 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'Amount plus withholding ('.number_format($payment->settledAmount(), 2).') is more than the outstanding '.number_format($outstanding, 2).' on this document.',
            ]);
        }
    }

    private function documentTotal(string $sourceType, int $sourceId): float
    {
        return match ($sourceType) {
            'sales_invoice' => SalesInvoice::findOrFail($sourceId)->billedAmount(),
            'order' => (function () use ($sourceId): float {
                $order = Order::findOrFail($sourceId);

                return $order->toDefaultAmount((float) $order->grand_total);
            })(),
            'product_purchase' => (function () use ($sourceId): float {
                $purchase = Purchase::findOrFail($sourceId);

                return $purchase->toDefaultAmount((float) $purchase->total_amount);
            })(),
            default => 0.0,
        };
    }

    /**
     * @return array{type: string, id: int}|null
     */
    private function resolveSettlementSource(FinancePayment $payment): ?array
    {
        if ($payment->sales_invoice_id) {
            return ['type' => 'sales_invoice', 'id' => (int) $payment->sales_invoice_id];
        }
        if ($payment->order_id) {
            return ['type' => 'order', 'id' => (int) $payment->order_id];
        }
        if ($payment->product_purchase_id) {
            return ['type' => 'product_purchase', 'id' => (int) $payment->product_purchase_id];
        }

        return null;
    }

}
