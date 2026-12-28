<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    protected $fillable = [
        'business_id', 'currency', 'timezone', 'reference_prefix', 'payment_instructions', 'submission_enabled',
        'meta_title', 'meta_description', 'maintenance_message', 'notify_new_request', 'notify_subscription',
    ];

    protected $casts = [
        'submission_enabled' => 'boolean',
        'notify_new_request' => 'boolean',
        'notify_subscription' => 'boolean',
    ];
}
