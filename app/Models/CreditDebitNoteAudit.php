<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CreditDebitNoteAudit extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = ['tenant_id', 'company_id', 'credit_debit_note_id', 'action', 'from_status', 'to_status', 'user_id', 'remarks'];
}
