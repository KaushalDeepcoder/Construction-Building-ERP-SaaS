<?php

namespace App\Services\Erp;

use App\Models\CreditDebitNote;
use App\Models\Expense;
use App\Models\FinancePayment;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalPostingService
{
    public function __construct(private readonly GlAccountMapper $mapper) {}

    /**
     * @param  array<int, array{line_type: string, debit?: float, credit?: float, reference_id?: int|null, memo?: string|null}>  $lines
     */
    public function postIfNew(string $sourceType, int $sourceId, string $entryDate, string $description, array $lines, ?int $createdBy = null): ?JournalEntry
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();

        $existing = JournalEntry::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (empty($lines)) {
            throw ValidationException::withMessages(['lines' => 'Journal entry must have at least one line.']);
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $dr = round((float) ($line['debit'] ?? 0), 2);
            $cr = round((float) ($line['credit'] ?? 0), 2);
            if ($dr > 0 && $cr > 0) {
                throw ValidationException::withMessages(['lines' => 'A single journal line cannot have both debit and credit.']);
            }
            $totalDebit += $dr;
            $totalCredit += $cr;
        }

        if (abs($totalDebit - $totalCredit) > 0.009) {
            throw ValidationException::withMessages(['lines' => "Unbalanced journal entry: DR={$totalDebit}, CR={$totalCredit}."]);
        }

        return DB::transaction(function () use ($tenantId, $companyId, $sourceType, $sourceId, $entryDate, $description, $lines, $createdBy): JournalEntry {
            $entry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'entry_date' => $entryDate,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'posted_at' => now(),
                'created_by' => $createdBy,
            ]);

            foreach ($lines as $line) {
                $dr = round((float) ($line['debit'] ?? 0), 2);
                $cr = round((float) ($line['credit'] ?? 0), 2);
                if ($dr == 0.0 && $cr == 0.0) {
                    continue;
                }

                JournalLine::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'journal_entry_id' => $entry->id,
                    'gl_account_id' => $this->mapper->accountIdFor($line['line_type']),
                    'line_type' => $line['line_type'],
                    'reference_id' => $line['reference_id'] ?? null,
                    'debit' => $dr,
                    'credit' => $cr,
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry->load('lines');
        });
    }

    /**
     * Drop the entry posted for a source document so it can be re-posted after an edit (or removed on delete).
     */
    public function removeFor(string $sourceType, int $sourceId): void
    {
        $entryIds = JournalEntry::query()->where('source_type', $sourceType)->where('source_id', $sourceId)->pluck('id');
        if ($entryIds->isEmpty()) {
            return;
        }

        JournalLine::query()->whereIn('journal_entry_id', $entryIds)->delete();
        JournalEntry::query()->whereKey($entryIds)->delete();
    }

    public function forExpense(Expense $expense, ?int $userId = null): ?JournalEntry
    {
        $amount = $expense->baseAmount();
        if ($amount <= 0.009) {
            return null;
        }

        $moneyLine = match (true) {
            $expense->usesCashInHand() => ['line_type' => JournalLine::TYPE_CASH, 'reference_id' => $expense->cash_in_hand_id],
            $expense->usesBank() => ['line_type' => JournalLine::TYPE_BANK, 'reference_id' => $expense->bank_account_id],
            default => ['line_type' => JournalLine::TYPE_CASH, 'reference_id' => null],
        };

        return $this->postIfNew('expense', $expense->id, $expense->expense_date->toDateString(), "Expense: {$expense->title}", [
            ['line_type' => JournalLine::TYPE_EXPENSE, 'reference_id' => $expense->expense_category_id, 'debit' => $amount, 'memo' => $expense->category],
            $moneyLine + ['credit' => $amount],
        ], $userId);
    }

    public function forSalesInvoice(SalesInvoice $invoice): ?JournalEntry
    {
        $gross = round((float) $invoice->grand_total, 2);
        $vat = round((float) $invoice->total_vat, 2);
        $net = round($gross - $vat, 2);

        $lines = [
            ['line_type' => JournalLine::TYPE_CUSTOMER, 'reference_id' => $invoice->customer_id, 'debit' => $gross],
            ['line_type' => JournalLine::TYPE_REVENUE, 'credit' => $net],
        ];
        if ($vat > 0.009) {
            $lines[] = ['line_type' => JournalLine::TYPE_VAT_PAYABLE, 'credit' => $vat];
        }

        return $this->postIfNew('sales_invoice', $invoice->id, $invoice->invoice_date->toDateString(), "Sales Invoice {$invoice->number}", $lines, $invoice->created_by);
    }

    public function forProductPurchase(Purchase $purchase): ?JournalEntry
    {
        $total = $purchase->toDefaultAmount((float) $purchase->total_amount);

        return $this->postIfNew('product_purchase', $purchase->id, $purchase->purchase_date->toDateString(), "Purchase {$purchase->reference_no}", [
            ['line_type' => JournalLine::TYPE_INVENTORY, 'debit' => $total],
            ['line_type' => JournalLine::TYPE_SUPPLIER, 'reference_id' => $purchase->supplier_id, 'credit' => $total],
        ], $purchase->created_by);
    }

    public function forFinancePayment(FinancePayment $payment): ?JournalEntry
    {
        $cashOrBank = $payment->usesCashInHand() ? JournalLine::TYPE_CASH : JournalLine::TYPE_BANK;
        $moneyAccountId = $payment->bank_account_id ?: $payment->cash_in_hand_id;
        $amount = round((float) $payment->amount, 2);
        $withheld = round((float) $payment->withholding_vat_amount + (float) $payment->withholding_tax_amount, 2);
        $settled = $payment->settledAmount();

        if ($settled <= 0.009) {
            return null;
        }

        // Party side is cleared by cash + withholding; withholding sits in a tax receivable (customer) or payable (supplier).
        $lines = match ($payment->kind) {
            FinancePayment::KIND_CUSTOMER_RECEIPT => [
                ['line_type' => $cashOrBank, 'reference_id' => $moneyAccountId, 'debit' => $amount],
                ['line_type' => JournalLine::TYPE_WHT_RECEIVABLE, 'reference_id' => $payment->customer_id, 'debit' => $withheld],
                ['line_type' => JournalLine::TYPE_CUSTOMER, 'reference_id' => $payment->customer_id, 'credit' => $settled],
            ],
            FinancePayment::KIND_SUPPLIER_PAYMENT => [
                ['line_type' => JournalLine::TYPE_SUPPLIER, 'reference_id' => $payment->supplier_id, 'debit' => $settled],
                ['line_type' => $cashOrBank, 'reference_id' => $moneyAccountId, 'credit' => $amount],
                ['line_type' => JournalLine::TYPE_WHT_PAYABLE, 'reference_id' => $payment->supplier_id, 'credit' => $withheld],
            ],
            FinancePayment::KIND_EXPENSE_PAYMENT => [
                ['line_type' => JournalLine::TYPE_EXPENSE, 'reference_id' => $payment->expense_category_id, 'debit' => $amount],
                ['line_type' => $cashOrBank, 'reference_id' => $payment->bank_account_id ?: $payment->cash_in_hand_id, 'credit' => $amount],
            ],
            default => [],
        };

        return $this->postIfNew('finance_payment', $payment->id, $payment->payment_date->toDateString(), "Payment {$payment->number}", $lines, $payment->created_by);
    }

    public function forCreditDebitNote(CreditDebitNote $note): ?JournalEntry
    {
        $gross = abs(round((float) $note->adjustment_amount, 2));
        $tax = abs(round((float) $note->total_tax, 2));
        $net = round($gross - $tax, 2);

        $lines = match ($note->transaction_type) {
            'sales_credit' => array_filter([
                ['line_type' => JournalLine::TYPE_REVENUE, 'debit' => $net],
                $tax > 0.009 ? ['line_type' => JournalLine::TYPE_VAT_PAYABLE, 'debit' => $tax] : null,
                ['line_type' => JournalLine::TYPE_CUSTOMER, 'reference_id' => $note->customer_id, 'credit' => $gross],
            ]),
            'sales_debit' => array_filter([
                ['line_type' => JournalLine::TYPE_CUSTOMER, 'reference_id' => $note->customer_id, 'debit' => $gross],
                ['line_type' => JournalLine::TYPE_REVENUE, 'credit' => $net],
                $tax > 0.009 ? ['line_type' => JournalLine::TYPE_VAT_PAYABLE, 'credit' => $tax] : null,
            ]),
            'purchase_credit' => array_filter([
                ['line_type' => JournalLine::TYPE_SUPPLIER, 'reference_id' => $note->supplier_id, 'debit' => $gross],
                ['line_type' => JournalLine::TYPE_INVENTORY, 'credit' => $net],
                $tax > 0.009 ? ['line_type' => JournalLine::TYPE_VAT_PAYABLE, 'credit' => $tax] : null,
            ]),
            'purchase_debit' => array_filter([
                ['line_type' => JournalLine::TYPE_INVENTORY, 'debit' => $net],
                $tax > 0.009 ? ['line_type' => JournalLine::TYPE_VAT_PAYABLE, 'debit' => $tax] : null,
                ['line_type' => JournalLine::TYPE_SUPPLIER, 'reference_id' => $note->supplier_id, 'credit' => $gross],
            ]),
            default => [],
        };

        return $this->postIfNew('credit_debit_note', $note->id, $note->note_date->toDateString(), "Note {$note->document_number}", array_values($lines), $note->created_by);
    }
}
