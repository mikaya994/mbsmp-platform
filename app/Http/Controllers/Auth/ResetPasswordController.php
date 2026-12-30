<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSecurityService;
use App\Services\ActivityLogger;
use App\Services\OtpService;
use App\Services\SecurityMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    public function showResetForm(Request $request, $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $email = mb_strtolower(trim($data['email']));
        if (! OtpService::checkResetToken($email, $data['token'])) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new code.']);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || $user->status === 'disabled') {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new code.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
            'must_change_password' => false,
        ])->save();

        OtpService::consumeResetToken($email);
        $user->revokeSessions(true); // sign out every existing session & API token

        AccountSecurityService::record($user, 'password_reset_completed', $user->status, $user->status, 'Password reset completed via email verification', null);
        ActivityLogger::log('auth.password_reset', $user->name . ' reset their password', $user);
        SecurityMailer::passwordChanged($user, true);

        return redirect()->route('login')->with('success', 'Your password has been reset. You can now sign in with your new password.');
    }
}
