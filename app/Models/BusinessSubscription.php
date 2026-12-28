<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSubscription extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'business_id', 'starts_at', 'expires_at', 'action', 'previous_expires_at', 'note', 'performed_by', 'created_at',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'expires_at' => 'date',
        'previous_expires_at' => 'date',
        'created_at' => 'datetime',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
