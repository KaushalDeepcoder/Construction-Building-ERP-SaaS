<?php

namespace App\Services\Erp;

use App\Models\CreditDebitNote;
use App\Models\CreditDebitNoteAudit;
use App\Models\PartyLedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditDebitNoteService
{
    public function __construct(
        private readonly StockLedgerService $stockLedger,
        private readonly JournalPostingService $journals
    ) {}

    public function approve(CreditDebitNote $note, ?int $userId = null): CreditDebitNote
    {
        return DB::transaction(function () use ($note, $userId): CreditDebitNote {
            $locked = CreditDebitNote::query()->lockForUpdate()->findOrFail($note->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only pending notes can be approved.']);
            }

            $locked->update(['status' => 'approved']);
            CreditDebitNoteAudit::create([
                'tenant_id' => $locked->tenant_id,
                'company_id' => $locked->company_id,
                'credit_debit_note_id' => $locked->id,
                'action' => 'approved',
                'from_status' => 'pending',
                'to_status' => 'approved',
                'user_id' => $userId,
            ]);

            return $locked->fresh();
        });
    }

    public function post(CreditDebitNote $note, ?int $userId = null): CreditDebitNote
    {
        return DB::transaction(function () use ($note, $userId): CreditDebitNote {
            $locked = CreditDebitNote::query()->with('items')->lockForUpdate()->findOrFail($note->id);

            // Idempotent if already posted
            if ($locked->status === 'completed' || $locked->posted_at !== null) {
                return $locked;
            }

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Note must be approved before posting.']);
            }

            $isSales = str_starts_with($locked->transaction_type, 'sales_');
            $partyType = $isSales ? 'customer' : 'supplier';
            $partyId = $isSales ? $locked->customer_id : $locked->supplier_id;

            if ($partyId) {
                $isCreditNote = $locked->note_kind === 'credit';
                $debit = ($isSales && ! $isCreditNote) || (! $isSales && $isCreditNote) ? (float) $locked->adjustment_amount : 0.0;
                $credit = $debit === 0.0 ? (float) $locked->adjustment_amount : 0.0;

                PartyLedgerEntry::create([
                    'tenant_id' => $locked->tenant_id,
                    'company_id' => $locked->company_id,
                    'party_type' => $partyType,
                    'party_id' => $partyId,
                    'credit_debit_note_id' => $locked->id,
                    'entry_code' => 'party',
                    'entry_date' => $locked->note_date->toDateString(),
                    'debit' => $debit,
                    'credit' => $credit,
                    'reference' => $locked->document_number,
                ]);
            }

            if ($locked->stock_movement_confirmed && ! $locked->stock_posted) {
                $adjType = $locked->transaction_type === 'sales_credit' ? 'in' : 'out';
                foreach ($locked->items as $item) {
                    if (! $item->affects_stock || ! $item->product_id || $item->stock_condition !== 'good') {
                        continue;
                    }
                    $this->stockLedger->adjustStock(
                        productId: $item->product_id,
                        quantity: (float) $item->quantity,
                        adjustmentType: $adjType,
                        warehouseId: null,
                        siteId: null,
                        notes: "Note {$locked->document_number}",
                        reference: $locked,
                        name: "Note {$locked->document_number}",
                        location: $item->stock_location ?: 'main',
                        createdBy: $userId
                    );
                }
                $locked->stock_posted = true;
            }

            $locked->status = 'completed';
            $locked->posted_at = now();
            $locked->save();

            $this->journals->forCreditDebitNote($locked);

            CreditDebitNoteAudit::create([
                'tenant_id' => $locked->tenant_id,
                'company_id' => $locked->company_id,
                'credit_debit_note_id' => $locked->id,
                'action' => 'posted',
                'from_status' => 'approved',
                'to_status' => 'completed',
                'user_id' => $userId,
            ]);

            return $locked->fresh('items');
        });
    }
}
