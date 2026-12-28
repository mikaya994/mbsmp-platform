<?php

namespace App\Support;

class FormFieldTypes
{
    public const TYPES = [
        'short_text' => ['label' => 'Short Text', 'icon' => 'bi-input-cursor-text'],
        'long_text' => ['label' => 'Long Text / Paragraph', 'icon' => 'bi-text-paragraph'],
        'email' => ['label' => 'Email', 'icon' => 'bi-envelope'],
        'phone' => ['label' => 'Phone Number', 'icon' => 'bi-telephone'],
        'number' => ['label' => 'Number', 'icon' => 'bi-123'],
        'date' => ['label' => 'Date', 'icon' => 'bi-calendar-event'],
        'time' => ['label' => 'Time', 'icon' => 'bi-clock'],
        'datetime' => ['label' => 'Date and Time', 'icon' => 'bi-calendar-week'],
        'dropdown' => ['label' => 'Dropdown Selection', 'icon' => 'bi-menu-button-wide'],
        'radio' => ['label' => 'Multiple Choice', 'icon' => 'bi-ui-radios'],
        'checkboxes' => ['label' => 'Checkboxes', 'icon' => 'bi-ui-checks'],
        'file' => ['label' => 'File Upload', 'icon' => 'bi-paperclip'],
        'image' => ['label' => 'Image Upload', 'icon' => 'bi-image'],
        'yes_no' => ['label' => 'Yes / No', 'icon' => 'bi-toggle-on'],
        'url' => ['label' => 'URL', 'icon' => 'bi-link-45deg'],
        'heading' => ['label' => 'Section Heading', 'icon' => 'bi-type-h1'],
        'description_text' => ['label' => 'Description Text', 'icon' => 'bi-card-text'],
        'signature' => ['label' => 'Signature', 'icon' => 'bi-vector-pen'],
    ];

    public const OPTION_TYPES = ['dropdown', 'radio', 'checkboxes'];
    public const FILE_TYPES = ['file', 'image'];
    public const STATIC_TYPES = ['heading', 'description_text'];
    public const INPUT_TYPES = [
        'short_text', 'long_text', 'email', 'phone', 'number', 'date', 'time', 'datetime',
        'dropdown', 'radio', 'checkboxes', 'file', 'image', 'yes_no', 'url', 'signature',
    ];

    public static function isValid(string $type): bool
    {
        return array_key_exists($type, self::TYPES);
    }

    public static function label(string $type): string
    {
        return self::TYPES[$type]['label'] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function icon(string $type): string
    {
        return self::TYPES[$type]['icon'] ?? 'bi-question-circle';
    }

    public static function hasOptions(string $type): bool
    {
        return in_array($type, self::OPTION_TYPES, true);
    }

    public static function isFile(string $type): bool
    {
        return in_array($type, self::FILE_TYPES, true);
    }

    public static function isStatic(string $type): bool
    {
        return in_array($type, self::STATIC_TYPES, true);
    }

    public static function isInput(string $type): bool
    {
        return in_array($type, self::INPUT_TYPES, true);
    }

    /** Returns metadata used by the builder UI. */
    public static function all(): array
    {
        $out = [];
        foreach (self::TYPES as $key => $meta) {
            $out[$key] = $meta + [
                'has_options' => self::hasOptions($key),
                'is_file' => self::isFile($key),
                'is_static' => self::isStatic($key),
            ];
        }

        return $out;
    }
}
