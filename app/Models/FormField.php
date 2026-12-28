<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormField extends Model
{
    use BelongsToBusiness, HasLocalizedContent;

    protected $fillable = [
        'business_id', 'form_id', 'section_id', 'type', 'label', 'label_sw', 'field_key', 'placeholder',
        'placeholder_sw', 'help_text', 'help_text_sw', 'is_required', 'default_value', 'default_value_sw', 'settings', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'settings' => 'array',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'section_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(FormFieldOption::class, 'field_id')->orderBy('sort_order')->orderBy('id');
    }

    public function condition(): ?FormCondition
    {
        return $this->form ? $this->form->conditions->firstWhere('target_field_id', $this->id) : null;
    }
}
