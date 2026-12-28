<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;

class BusinessBranding extends Model
{
    use HasLocalizedContent;

    protected $fillable = [
        'business_id', 'primary_color', 'secondary_color', 'background_color', 'font_family',
        'logo', 'favicon', 'banner', 'welcome_message', 'welcome_message_sw', 'description', 'description_sw',
        'about_text', 'about_text_sw', 'contact_email', 'contact_phone',
        'whatsapp_number', 'address', 'footer_text', 'footer_text_sw', 'social_links', 'draft_data', 'published_at',
    ];

    protected $casts = [
        'social_links' => 'array',
        'draft_data' => 'array',
        'published_at' => 'datetime',
    ];

    /** Returns the live value, or the draft preview value when preview is requested. */
    public function value(string $key, bool $preview = false)
    {
        if ($preview && ! empty($this->draft_data) && array_key_exists($key, $this->draft_data)) {
            return $this->draft_data[$key];
        }

        return $this->{$key};
    }
}
