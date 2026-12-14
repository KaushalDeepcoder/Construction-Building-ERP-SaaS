<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancePayment extends Model
{
    use BelongsToCompany, BelongsToTenant;

    public const KIND_CUSTOMER_RECEIPT = 'customer_receipt';

    public const KIND_SUPPLIER_PAYMENT = 'supplier_payment';

    public const KIND_EXPENSE_PAYMENT = 'expense_payment';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_CONFIRMED = 'confirmed';

    protected $fillable = [
        'tenant_id', 'company_id', 'kind', 'number', 'payment_date', 'method', 'status',
        'customer_id', 'supplier_id', 'user_id', 'site_id', 'order_id', 'sales_invoice_id',
        'product_purchase_id', 'expense_category_id', 'bank_account_id', 'cash_in_hand_id',
        'payee_name', 'reference', 'amount',
        'withholding_vat_rate', 'withholding_vat_amount', 'withholding_vat_status', 'withholding_vat_paid_on', 'withholding_vat_bank_account_id',
        'withholding_tax_rate', 'withholding_tax_amount', 'withholding_tax_status', 'withholding_tax_paid_on', 'withholding_tax_bank_account_id',
        'notes', 'confirmed_by', 'confirmed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'withholding_vat_rate' => 'decimal:2',
            'withholding_vat_amount' => 'decimal:2',
            'withholding_vat_paid_on' => 'date',
            'withholding_tax_rate' => 'decimal:2',
            'withholding_tax_amount' => 'decimal:2',
            'withholding_tax_paid_on' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function usesCashInHand(): bool
    {
        return in_array($this->method, ['cash', 'cash_in_hand'], true);
    }

    public function settledAmount(): float
    {
        return round((float) $this->amount + (float) $this->withholding_vat_amount + (float) $this->withholding_tax_amount, 2);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'product_purchase_id');
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function cashInHand(): BelongsTo
    {
        return $this->belongsTo(CashInHand::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FinancePaymentItem::class);
    }

    public function paymentNotes(): HasMany
    {
        return $this->hasMany(FinancePaymentNote::class);
    }
}
