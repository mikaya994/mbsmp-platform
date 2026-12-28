<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FormSubmission extends Model
{
    use BelongsToBusiness, HasFactory;

    public const STATUSES = [
        'pending_review' => 'Pending Review',
        'under_review' => 'Under Review',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'awaiting_payment' => 'Awaiting Payment',
        'payment_confirmed' => 'Payment Confirmed',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'ready_for_delivery' => 'Ready for Delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'business_id', 'form_id', 'customer_id', 'reference_no', 'status', 'customer_name',
        'customer_phone', 'customer_email', 'form_title', 'submitted_at', 'ip_address', 'meta',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'meta' => 'array',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SubmissionAnswer::class, 'submission_id');
    }

    public function job(): HasOne
    {
        return $this->hasOne(Job::class, 'submission_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'submission_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', $this->status));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucwords(str_replace('_', ' ', $this->status));
    }

    public function statusBadgeClass(): string
    {
        $map = [
            'pending_review' => 'warning text-dark',
            'under_review' => 'info text-dark',
            'accepted' => 'primary',
            'rejected' => 'danger',
            'awaiting_payment' => 'warning text-dark',
            'payment_confirmed' => 'success',
            'in_progress' => 'info text-dark',
            'completed' => 'success',
            'ready_for_delivery' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'secondary',
        ];

        return $map[$this->status] ?? 'secondary';
    }
}
