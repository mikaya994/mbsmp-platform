<?php

namespace App\Support;

class Locale
{
    /** Supported interface languages. Add a new code + lang/{code} directory to extend. */
    public const SUPPORTED = [
        'en' => 'English',
        'sw' => 'Kiswahili',
    ];

    /** @return array<int, string> */
    public static function codes(): array
    {
        return array_keys(self::SUPPORTED);
    }

    public static function label(string $code): string
    {
        return self::SUPPORTED[$code] ?? strtoupper($code);
    }

    public static function isSupported($locale): bool
    {
        return is_string($locale) && $locale !== '' && array_key_exists($locale, self::SUPPORTED);
    }

    /** Accepts en, en-US, sw, sw-TZ, kiswahili, swahili; returns a supported code or null. */
    public static function normalize($locale): ?string
    {
        if (! is_string($locale) || trim($locale) === '') {
            return null;
        }
        $locale = strtolower(trim($locale));
        if (in_array($locale, ['kiswahili', 'swahili', 'swahili (kiswahili)'], true)) {
            return 'sw';
        }
        if (in_array($locale, ['english', 'eng'], true)) {
            return 'en';
        }
        $short = substr($locale, 0, 2);
        $short = str_replace('_', '-', $locale) === 'sw' ? 'sw' : $short;

        return self::isSupported($short) ? $short : null;
    }

    public static function current(): string
    {
        $locale = app()->getLocale();

        return self::isSupported($locale) ? $locale : config('app.fallback_locale', 'en');
    }
}
