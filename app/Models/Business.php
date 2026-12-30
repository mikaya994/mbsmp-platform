<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'address', 'status',
        'subscription_starts_at', 'subscription_expires_at', 'notes', 'created_by', 'is_demo',
    ];

    protected $casts = [
        'subscription_starts_at' => 'date',
        'subscription_expires_at' => 'date',
        'is_demo' => 'boolean',
    ];

    public function settings(): HasOne
    {
        return $this->hasOne(BusinessSetting::class);
    }

    public function branding(): HasOne
    {
        return $this->hasOne(BusinessBranding::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BusinessSubscription::class)->latest('id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function adminUsers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_BUSINESS_ADMIN);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->subscription_expires_at && $this->subscription_expires_at->lt(now()->startOfDay()));
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function daysUntilExpiry(): ?int
    {
        if (! $this->subscription_expires_at) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->subscription_expires_at->startOfDay(), false);
    }
}
