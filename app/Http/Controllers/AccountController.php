<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use App\Services\AccountSecurityService;
use App\Services\ActivityLogger;
use App\Services\OtpService;
use App\Services\SecurityMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $recentActivity = ActivityLog::where('user_id', $user->id)->latest('id')->limit(15)->get();
        $managementHistory = $user->managementHistory()->with('actor')->limit(10)->get();
        $activeTokens = $user->tokens()->count();

        return view('account.edit', compact('user', 'recentActivity', 'managementHistory', 'activeTokens'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'locale' => ['nullable', 'in:' . implode(',', \App\Support\Locale::codes())],
        ]);
        $user->update($data);
        if (! empty($data['locale'])) {
            app()->setLocale($data['locale']);
            if ($request->hasSession()) {
                $request->session()->put('locale', $data['locale']);
            }
            \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::make('locale', $data['locale'], 60 * 24 * 365));
        }
        ActivityLogger::log('account.updated', $user->name . ' updated their account profile', $user);

        return back()->with('success', __('app.account.profile_updated'));
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);
        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ])->save();
        $user->revokeSessions(true, true);
        AccountSecurityService::record($user, 'password_changed', $user->status, $user->status, 'Password changed from account settings', $user);
        ActivityLogger::log('auth.password_changed', $user->name . ' changed their password', $user);
        SecurityMailer::passwordChanged($user);

        return back()->with('success', 'Password changed. Other sessions were signed out.');
    }

    public function logoutOtherSessions(Request $request)
    {
        $user = $request->user();
        $user->revokeSessions(true, true);
        ActivityLogger::log('auth.sessions_revoked', $user->name . ' signed out of other active sessions', $user);

        return back()->with('success', 'All other active sessions and mobile tokens were signed out.');
    }

    public function requestRecovery(Request $request)
    {
        $user = $request->user();
        OtpService::request($user->email, $request->ip());

        return redirect()->route('password.verify.form', ['email' => $user->email])
            ->with('success', 'If an account exists for that email address, we have sent a 6-digit verification code. It expires in 5 minutes.');
    }
}
