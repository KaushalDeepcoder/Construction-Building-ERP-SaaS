<?php

namespace App\Services\Erp;

use App\Models\CompanyAsset;
use App\Models\JournalLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AssetDepreciationService
{
    public function __construct(private readonly JournalPostingService $journals) {}

    public function fundAsset(CompanyAsset $asset, ?int $userId = null): CompanyAsset
    {
        return DB::transaction(function () use ($asset, $userId): CompanyAsset {
            $locked = CompanyAsset::query()->lockForUpdate()->findOrFail($asset->id);
            if ($locked->funded_at !== null) {
                return $locked;
            }

            $creditType = match ($locked->funding_method) {
                'supplier' => JournalLine::TYPE_ASSET_PAYABLE,
                'capital', 'opening' => JournalLine::TYPE_CAPITAL,
                default => JournalLine::TYPE_BANK,
            };

            $entry = $this->journals->postIfNew(
                'asset_funding',
                $locked->id,
                $locked->purchase_date->toDateString(),
                "Asset Funding: {$locked->asset_code}",
                [
                    ['line_type' => JournalLine::TYPE_FIXED_ASSET, 'reference_id' => $locked->id, 'debit' => (float) $locked->purchase_value],
                    ['line_type' => $creditType, 'reference_id' => $locked->bank_account_id ?: $locked->supplier_id, 'credit' => (float) $locked->purchase_value],
                ],
                $userId
            );

            $locked->update([
                'funded_at' => now(),
                'funding_journal_entry_id' => $entry?->id,
            ]);

            return $locked->fresh();
        });
    }

    public function depreciateMonth(CompanyAsset $asset, Carbon $month, ?int $userId = null): ?float
    {
        return DB::transaction(function () use ($asset, $month, $userId): ?float {
            $locked = CompanyAsset::query()->lockForUpdate()->findOrFail($asset->id);
            if ($locked->status !== 'active' || $locked->useful_life_months <= 0) {
                return null;
            }

            $depreciableBase = round((float) $locked->purchase_value - (float) $locked->residual_value, 2);
            $monthly = round($depreciableBase / $locked->useful_life_months, 2);
            $remaining = round((float) $locked->current_value - (float) $locked->residual_value, 2);
            $amount = min($monthly, max(0.0, $remaining));

            if ($amount <= 0.009) {
                return null;
            }

            $yyyymm = (int) $month->format('Ym');
            $sourceId = ($locked->id * 1_000_000) + $yyyymm;

            $existing = $this->journals->postIfNew(
                'asset_depreciation',
                $sourceId,
                $month->copy()->endOfMonth()->toDateString(),
                "Depreciation {$locked->asset_code} ({$yyyymm})",
                [
                    ['line_type' => JournalLine::TYPE_DEPRECIATION_EXPENSE, 'reference_id' => $locked->id, 'debit' => $amount],
                    ['line_type' => JournalLine::TYPE_FIXED_ASSET, 'reference_id' => $locked->id, 'credit' => $amount],
                ],
                $userId
            );

            if ($existing && $existing->wasRecentlyCreated) {
                $locked->update([
                    'current_value' => round((float) $locked->current_value - $amount, 2),
                    'accumulated_depreciation' => round((float) $locked->accumulated_depreciation + $amount, 2),
                    'last_depreciated_on' => $month->copy()->endOfMonth()->toDateString(),
                ]);

                return $amount;
            }

            return null;
        });
    }
}
