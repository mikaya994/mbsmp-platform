<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = PlatformSetting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('superadmin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:100'],
            'default_currency' => ['required', 'string', 'max:10'],
            'support_email' => ['nullable', 'email', 'max:190'],
            'platform_tagline' => ['nullable', 'string', 'max:255'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($data as $key => $value) {
            PlatformSetting::set($key, $value, 'general');
        }
        ActivityLogger::log('platform.settings_updated', 'Platform settings updated');

        return back()->with('success', 'Platform settings saved.');
    }
}
