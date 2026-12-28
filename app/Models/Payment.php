<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToBusiness, HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'partially_paid' => 'Partially Paid',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    public const METHODS = [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile Money',
        'bank_transfer' => 'Bank Transfer',
        'card' => 'Card',
        'other' => 'Other',
    ];

    protected $fillable = [
        'business_id', 'job_id', 'submission_id', 'customer_id', 'reference_no', 'amount_payable',
        'amount_paid', 'method', 'transaction_ref', 'payment_date', 'status', 'notes',
        'recorded_by', 'confirmed_by', 'confirmed_at',
    ];

    protected $casts = [
        'amount_payable' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'payment_date' => 'date',
        'confirmed_at' => 'datetime',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        $map = [
            'pending' => 'warning text-dark',
            'partially_paid' => 'info text-dark',
            'paid' => 'success',
            'failed' => 'danger',
            'refunded' => 'secondary',
        ];

        return $map[$this->status] ?? 'secondary';
    }
}
