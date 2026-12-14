<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['tenant_id', 'site_id', 'account_id', 'bank_account_id', 'category', 'title', 'amount', 'expense_date', 'notes'];

    protected function casts(): array
    {
        return ['expense_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
    public function bankAccount(): BelongsTo { return $this->belongsTo(BankAccount::class); }
}
