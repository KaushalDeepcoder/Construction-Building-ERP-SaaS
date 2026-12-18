<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalLine extends Model
{
    use BelongsToCompany, BelongsToTenant;

    public const TYPE_BANK = 'bank';

    public const TYPE_CASH = 'cash';

    public const TYPE_CUSTOMER = 'customer';

    public const TYPE_INVENTORY = 'inventory';

    public const TYPE_FIXED_ASSET = 'fixed_asset';

    public const TYPE_SUPPLIER = 'supplier';

    public const TYPE_ASSET_PAYABLE = 'asset_payable';

    public const TYPE_LOAN = 'loan';

    public const TYPE_VAT_PAYABLE = 'vat_payable';

    public const TYPE_WHT_PAYABLE = 'wht_payable';

    public const TYPE_WHT_RECEIVABLE = 'wht_receivable';

    public const TYPE_CAPITAL = 'capital';

    public const TYPE_REVENUE = 'revenue';

    public const TYPE_GAIN = 'gain';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_COGS = 'cogs';

    public const TYPE_DEPRECIATION_EXPENSE = 'depreciation_expense';

    protected $fillable = [
        'tenant_id', 'company_id', 'journal_entry_id', 'gl_account_id',
        'line_type', 'reference_id', 'debit', 'credit', 'memo',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function glAccount(): BelongsTo
    {
        return $this->belongsTo(GlAccount::class);
    }
}
