<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountManagementLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'action', 'previous_status', 'new_status', 'reason',
        'performed_by', 'ip_address', 'created_at',
    ];

    protected $casts = ['created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'performed_by')->withTrashed();
    }
}
