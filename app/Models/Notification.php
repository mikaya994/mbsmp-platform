<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'user_id', 'type', 'title', 'message', 'data', 'action_url', 'channels', 'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'channels' => 'array',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
