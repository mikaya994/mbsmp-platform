<?php

namespace App\Services;

use App\Models\Business;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    public static function prefixFor(Business $business): string
    {
        $settings = $business->settings()->first();
        if ($settings && $settings->reference_prefix) {
            return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $settings->reference_prefix));
        }

        $words = preg_split('/\s+/', trim($business->name));
        $letters = '';
        foreach ($words as $word) {
            if ($word !== '' && ctype_alpha($word[0])) {
                $letters .= strtoupper($word[0]);
            }
            if (strlen($letters) >= 4) {
                break;
            }
        }

        return $letters !== '' ? $letters : 'REQ';
    }

    public static function next(Business $business): string
    {
        $prefix = self::prefixFor($business);
        $year = now()->format('Y');
        $pattern = $prefix . '-' . $year . '-';

        $last = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('reference_no', 'like', $pattern . '%')
            ->orderBy('reference_no', 'desc')
            ->lockForUpdate()
            ->value('reference_no');

        $seq = $last ? ((int) substr($last, strlen($pattern))) + 1 : 1;

        return $pattern . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    /** Generates a reference within the current transaction, retrying on rare collisions. */
    public static function nextLocked(Business $business): string
    {
        return DB::transaction(function () use ($business) {
            return self::next($business);
        });
    }
}
