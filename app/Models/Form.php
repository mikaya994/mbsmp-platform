<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Form extends Model
{
    use BelongsToBusiness, HasFactory, HasLocalizedContent, SoftDeletes;

    protected $fillable = [
        'business_id', 'category_id', 'service_id', 'title', 'title_sw', 'slug', 'description', 'description_sw', 'status',
        'is_template', 'template_name', 'appearance', 'available_from', 'expires_at',
        'success_message', 'success_message_sw', 'submit_label', 'submit_label_sw', 'sort_order',
    ];

    protected $casts = [
        'appearance' => 'array',
        'is_template' => 'boolean',
        'available_from' => 'date',
        'expires_at' => 'date',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(FormSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(FormCondition::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function availabilityState(): string
    {
        $today = now()->startOfDay();
        if ($this->available_from && $this->available_from->gt($today)) {
            return 'not_yet';
        }
        if ($this->expires_at && $this->expires_at->lt($today)) {
            return 'expired';
        }

        return 'open';
    }
}
