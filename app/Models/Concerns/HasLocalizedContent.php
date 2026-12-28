<?php

namespace App\Models\Concerns;

/**
 * Localized attribute fallback: returns \<field>_<locale> when the current
 * locale is not the fallback locale and the translation is filled, otherwise
 * returns the default column. Works for any future locale column.
 */
trait HasLocalizedContent
{
    public function localized(string $field, ?string $locale = null)
    {
        $locale = $locale ?: app()->getLocale();
        $fallback = config('app.fallback_locale', 'en');

        if ($locale && $locale !== $fallback) {
            $translated = $this->getAttribute($field . '_' . $locale);
            if (is_string($translated) && trim($translated) !== '') {
                return $translated;
            }
        }

        return $this->getAttribute($field);
    }
}
