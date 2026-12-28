<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business->load(['settings', 'branding']);

        return view('business.settings.index', compact('business'));
    }

    public function update(Request $request)
    {
        $business = $request->user()->business;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:60', 'timezone'],
            'reference_prefix' => ['nullable', 'alpha_num', 'max:8'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'submission_enabled' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'notify_new_request' => ['nullable', 'boolean'],
            'notify_subscription' => ['nullable', 'boolean'],
        ]);

        $business->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        $business->settings->update([
            'currency' => $data['currency'],
            'timezone' => $data['timezone'],
            'reference_prefix' => $data['reference_prefix'] ? strtoupper($data['reference_prefix']) : null,
            'payment_instructions' => $data['payment_instructions'] ?? null,
            'submission_enabled' => $request->boolean('submission_enabled'),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'maintenance_message' => $data['maintenance_message'] ?? null,
            'notify_new_request' => $request->boolean('notify_new_request'),
            'notify_subscription' => $request->boolean('notify_subscription'),
        ]);

        ActivityLogger::log('settings.updated', 'Business settings updated', $business);

        return back()->with('success', 'Business settings saved.');
    }
}
