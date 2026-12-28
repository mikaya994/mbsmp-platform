<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $action, string $description, $subject = null, array $properties = [], ?int $businessId = null): ?ActivityLog
    {
        try {
            $user = Auth::user();
            if ($businessId === null && $subject && isset($subject->business_id)) {
                $businessId = $subject->business_id;
            }
            if ($businessId === null && $user && ! $user->isSuperAdmin()) {
                $businessId = $user->business_id;
            }

            return ActivityLog::create([
                'business_id' => $businessId,
                'user_id' => $user ? $user->id : null,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id' => $subject ? $subject->id : null,
                'ip_address' => request() ? request()->ip() : null,
                'user_agent' => request() ? substr((string) request()->userAgent(), 0, 250) : null,
                'properties' => $properties ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
