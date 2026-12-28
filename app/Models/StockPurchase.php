<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockPurchase extends Model
{
    use BelongsToBusiness;

    public const STATUS_POSTED = 'posted';
    public const STATUS_REVERSED = 'reversed';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_PAID = 'paid';

    protected $fillable = [
        'business_id', 'expense_category_id', 'product_name', 'description', 'quantity', 'unit',
        'unit_price', 'total_cost', 'supplier', 'purchase_date', 'payment_status', 'amount_paid',
        'payment_method', 'reference', 'receipt_path', 'recorded_by', 'status',
        'reversed_at', 'reversed_by', 'reversal_reason',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'purchase_date' => 'date',
        'reversed_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id')->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function scopePosted($query)
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function isReversed(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }

    public function balanceDue(): float
    {
        return round(max(0, (float) $this->total_cost - (float) $this->amount_paid), 2);
    }

    public function paymentStatusLabel(): string
    {
        return __('finance.payment_status.' . ($this->payment_status ?: 'unpaid'));
    }

    public function statusLabel(): string
    {
        return $this->isReversed() ? __('finance.txn.reversed') : __('finance.txn.posted');
    }
}
