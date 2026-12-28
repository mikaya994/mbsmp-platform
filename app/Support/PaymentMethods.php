<?php

namespace App\Support;

class PaymentMethods
{
    /** Core methods required by the daily cashbook (Cash, Mobile Money, Bank, Other). */
    public const LABELS = [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile Money',
        'bank' => 'Bank',
        'other' => 'Other',
    ];

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    /** Module methods plus legacy payment methods already stored in the database. */
    public static function allKeys(): array
    {
        return array_values(array_unique(array_merge(self::keys(), array_keys(\App\Models\Payment::METHODS))));
    }

    public static function label(?string $method): string
    {
        $method = $method ?: 'other';
        $key = 'finance.methods.' . $method;
        $translated = __($key);

        return $translated === $key ? ucwords(str_replace('_', ' ', $method)) : $translated;
    }
}
