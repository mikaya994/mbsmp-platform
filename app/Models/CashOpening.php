<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashOpening extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'opening_date', 'opening_balance', 'note', 'recorded_by'];

    protected $casts = [
        'opening_date' => 'date',
        'opening_balance' => 'decimal:2',
    ];

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
