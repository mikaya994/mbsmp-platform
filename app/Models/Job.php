<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use BelongsToBusiness, HasFactory;

    public const STATUSES = FormSubmission::STATUSES;

    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    public const PAYMENT_STATUSES = [
        'pending' => 'Pending',
        'partially_paid' => 'Partially Paid',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    protected $fillable = [
        'business_id', 'submission_id', 'assigned_to', 'title', 'description', 'priority', 'status',
        'payment_status', 'price', 'due_date', 'delivery_authorized', 'delivery_authorized_at',
        'delivery_message', 'completed_at', 'delivered_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'delivery_authorized' => 'boolean',
        'due_date' => 'date',
        'delivery_authorized_at' => 'datetime',
        'completed_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(JobAssignment::class)->latest('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(JobStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function internalNotes(): HasMany
    {
        return $this->hasMany(JobInternalNote::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'job_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', $this->status));
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucwords(str_replace('_', ' ', $this->payment_status));
    }

    public function paidTotal(): float
    {
        return (float) $this->payments()
            ->whereIn('status', ['paid', 'partially_paid'])
            ->sum('amount_paid');
    }

    public function balanceDue(): float
    {
        return max(0, round((float) $this->price - $this->paidTotal(), 2));
    }
}
