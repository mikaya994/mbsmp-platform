<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Form;
use App\Models\Service;

class SitePresenter
{
    public const BRANDING_KEYS = [
        'primary_color', 'secondary_color', 'background_color', 'font_family', 'logo', 'favicon',
        'banner', 'welcome_message', 'description', 'about_text', 'contact_email', 'contact_phone',
        'whatsapp_number', 'address', 'footer_text', 'social_links',
        'welcome_message_sw', 'description_sw', 'about_text_sw', 'footer_text_sw',
    ];

    public static function brandingValues(Business $business, bool $preview = false): array
    {
        $branding = $business->branding;
        $values = [];
        foreach (self::BRANDING_KEYS as $key) {
            $values[$key] = $branding ? $branding->value($key, $preview) : null;
        }
        $values['social_links'] = is_array($values['social_links']) ? $values['social_links'] : [];
        $values['contact_email'] = $values['contact_email'] ?: $business->email;
        $values['contact_phone'] = $values['contact_phone'] ?: $business->phone;
        $values['address'] = $values['address'] ?: $business->address;

        return $values;
    }

    public static function data(Business $business, bool $preview = false): array
    {
        $business->loadMissing(['branding', 'settings']);
        $branding = self::brandingValues($business, $preview);

        $categories = CategoryTree::forBusiness($business->id, ! $preview);
        $allCategoryIds = [];
        foreach (CategoryTree::flatten($categories) as $row) {
            $allCategoryIds[] = $row['category']->id;
        }

        $servicesQuery = Service::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->with(['category', 'form']);
        if (! $preview) {
            $servicesQuery->whereIn('category_id', $allCategoryIds ?: [0]);
        }
        $services = $servicesQuery->orderBy('sort_order')->orderBy('name')->get();

        $forms = Form::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->published()
            ->orderBy('sort_order')
            ->get();

        return [
            'business' => $business,
            'branding' => $branding,
            'settings' => $business->settings,
            'categories' => $categories,
            'services' => $services,
            'forms' => $forms,
            'isPreview' => $preview,
            'baseUrl' => $preview ? url('admin/branding/preview') : url('/' . $business->slug),
        ];
    }

    /** Finds the business for a public slug and validates availability. */
    public static function resolvePublic(string $slug): ?Business
    {
        $business = Business::with(['branding', 'settings'])->where('slug', $slug)->first();
        if (! $business) {
            return null;
        }
        SubscriptionService::syncStatus($business, false);

        return $business;
    }

    public static function isAvailable(Business $business): bool
    {
        return $business->status === 'active' && ! $business->isExpired();
    }
}
