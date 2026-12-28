<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'user_id', 'subject', 'message', 'priority', 'status', 'response',
        'responded_by', 'responded_at',
    ];

    protected $casts = ['responded_at' => 'datetime'];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
