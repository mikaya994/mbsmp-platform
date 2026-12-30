<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountSecurityService;
use App\Services\ActivityLogger;
use App\Services\SecurityMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordChangeController extends Controller
{
    public function edit()
    {
        return view('auth.change-password');
    }

    public function update(Request $request)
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

        // Sign out other web sessions and all API tokens, keep the current session.
        $user->revokeSessions(true, true);
        AccountSecurityService::record($user, 'password_changed', $user->status, $user->status, 'Password changed from account settings', $user);
        ActivityLogger::log('auth.password_changed', $user->name . ' changed their password', $user);
        SecurityMailer::passwordChanged($user);

        return redirect()->route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'admin.dashboard')
            ->with('success', 'Password updated successfully. Other sessions were signed out.');
    }
}
