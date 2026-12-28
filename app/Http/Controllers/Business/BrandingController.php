<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\SitePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandingController extends Controller
{
    public const TEXT_FIELDS = [
        'primary_color', 'secondary_color', 'background_color', 'font_family', 'welcome_message',
        'description', 'about_text', 'contact_email', 'contact_phone', 'whatsapp_number', 'address', 'footer_text',
        'welcome_message_sw', 'description_sw', 'about_text_sw', 'footer_text_sw',
    ];

    public function edit(Request $request)
    {
        $business = $request->user()->business->load(['branding', 'settings']);
        $branding = $business->branding;
        $draft = $branding->draft_data ?? [];
        $values = [];
        foreach (SitePresenter::BRANDING_KEYS as $key) {
            $values[$key] = array_key_exists($key, $draft) ? $draft[$key] : $branding->{$key};
        }
        $values['social_links'] = is_array($values['social_links']) ? $values['social_links'] : [];
        $hasDraft = ! empty($draft);

        return view('business.branding.edit', compact('business', 'branding', 'values', 'hasDraft'));
    }

    public function update(Request $request)
    {
        $business = $request->user()->business;
        $branding = $business->branding;

        $request->validate([
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font_family' => ['required', 'in:system,inter,serif,mono,rounded'],
            'welcome_message' => ['nullable', 'string', 'max:190'],
            'welcome_message_sw' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:1500'],
            'description_sw' => ['nullable', 'string', 'max:1500'],
            'about_text' => ['nullable', 'string', 'max:5000'],
            'about_text_sw' => ['nullable', 'string', 'max:5000'],
            'footer_text_sw' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'favicon' => ['nullable', 'file', 'mimes:jpg,jpeg,png,ico,webp', 'max:1024'],
            'banner' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'action' => ['required', 'in:draft,publish'],
        ]);

        $data = [];
        foreach (self::TEXT_FIELDS as $field) {
            $data[$field] = $request->input($field);
        }
        $data['social_links'] = array_filter(
            (array) $request->input('social_links', []),
            fn ($v) => is_string($v) && trim($v) !== ''
        );

        foreach (['logo', 'favicon', 'banner'] as $image) {
            if ($request->hasFile($image)) {
                $data[$image] = $this->storeImage($request->file($image), $business->id, $image);
            } elseif ($request->boolean('remove_' . $image)) {
                $data[$image] = null;
            }
        }

        if ($request->input('action') === 'publish') {
            $branding->update($data + ['published_at' => now(), 'draft_data' => null]);
            $message = 'Branding published to the public website.';
            ActivityLogger::log('branding.published', 'Branding published for "' . $business->name . '"', $business);
        } else {
            $existing = $branding->draft_data ?? [];
            $branding->update(['draft_data' => array_merge($existing, $data)]);
            $message = 'Branding draft saved. Publish when ready.';
            ActivityLogger::log('branding.draft_saved', 'Branding draft saved for "' . $business->name . '"', $business);
        }

        return back()->with('success', $message);
    }

    public function preview(Request $request)
    {
        $business = $request->user()->business->load(['branding', 'settings']);
        $site = SitePresenter::data($business, true);
        $featured = $site['services']->where('is_featured', true)->take(6)->values();
        if ($featured->isEmpty()) {
            $featured = $site['services']->take(6)->values();
        }

        return response()->view('public.home', ['site' => $site, 'preview' => true, 'featured' => $featured]);
    }

    public function discardDraft(Request $request)
    {
        $business = $request->user()->business;
        $business->branding->update(['draft_data' => null]);
        ActivityLogger::log('branding.draft_discarded', 'Branding draft discarded', $business);

        return back()->with('success', 'Draft discarded.');
    }

    protected function storeImage($file, int $businessId, string $prefix): string
    {
        $dir = 'uploads/branding/' . $businessId;
        $name = $prefix . '_' . time() . '_' . Str::lower(Str::random(6)) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path($dir), $name);

        return $dir . '/' . $name;
    }
}
