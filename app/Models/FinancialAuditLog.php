<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class FinancialAuditLog extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $fillable = [
        'business_id', 'auditable_type', 'auditable_id', 'action', 'user_id', 'changes', 'note', 'created_at',
    ];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Persist an immutable audit row for any financial change. */
    public static function record(int $businessId, $auditable, string $action, ?int $userId = null, array $changes = [], ?string $note = null): self
    {
        return self::create([
            'business_id' => $businessId,
            'auditable_type' => is_object($auditable) ? get_class($auditable) : (string) $auditable,
            'auditable_id' => is_object($auditable) ? (int) $auditable->getKey() : (int) $auditable,
            'action' => $action,
            'user_id' => $userId,
            'changes' => $changes ?: null,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
