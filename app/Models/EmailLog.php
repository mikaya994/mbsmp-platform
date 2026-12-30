<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'to_email', 'subject', 'event', 'body', 'status', 'error', 'is_demo', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'is_demo' => 'boolean',
    ];
}
