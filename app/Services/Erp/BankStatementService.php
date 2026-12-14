<?php

namespace App\Services\Erp;

use App\Models\BankStatement;
use Illuminate\Support\Facades\DB;

class BankStatementService
{
    public function confirm(BankStatement $statement, ?int $userId = null): BankStatement
    {
        return DB::transaction(function () use ($statement, $userId): BankStatement {
            $locked = BankStatement::query()->with('lines')->lockForUpdate()->findOrFail($statement->id);
            if ($locked->isConfirmed()) {
                return $locked;
            }

            $totalCredit = round((float) $locked->lines->sum('credit'), 2);
            $totalDebit = round((float) $locked->lines->sum('debit'), 2);
            $closing = round((float) $locked->opening_balance + $totalCredit - $totalDebit, 2);

            $locked->update([
                'total_credit' => $totalCredit,
                'total_debit' => $totalDebit,
                'closing_balance' => $closing,
                'status' => 'confirmed',
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            return $locked->fresh('lines');
        });
    }
}
