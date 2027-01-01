<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isSuperAdmin() ? 'superadmin.dashboard' : 'admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
            'locale' => ['nullable', 'in:' . implode(',', \App\Support\Locale::codes())],
        ]);

        $login = trim($credentials['login']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $throttleKey = mb_strtolower($login) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => __('auth.throttle', ['seconds' => $seconds]),
            ]);
        }

        $remember = $request->boolean('remember');
        $candidate = User::where($field, $login)->first();
        if (! $candidate && $field === 'username') {
            // Usernames are matched case-insensitively (e.g. "SuperAdmin" finds "superadmin").
            $candidate = User::whereRaw('LOWER(username) = ?', [mb_strtolower($login)])->first();
        }
        // Tolerate passwords pasted with leading/trailing spaces before rejecting them.
        $supplied = $credentials['password'];
        $passwordMatches = $candidate && (Hash::check($supplied, $candidate->password) || Hash::check(trim($supplied), $candidate->password));

        if ($candidate && $passwordMatches) {
            if ($candidate->status !== 'active') {
                RateLimiter::hit($throttleKey, 60);
                ActivityLogger::log('auth.login_blocked', 'Sign-in refused for ' . $login . ' (account ' . $candidate->status . ')');
                throw ValidationException::withMessages([
                    'login' => $candidate->blockedMessage() ?: 'Your account is not active. Contact the platform administrator.',
                ]);
            }
            Auth::login($candidate, $remember);
        } else {
            RateLimiter::hit($throttleKey, 60);
            ActivityLogger::log('auth.login_failed', 'Failed login attempt for ' . $login);
            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put('session_issued_at', now()->timestamp);

        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        $chosenLocale = \App\Support\Locale::normalize($request->input('locale'));
        if ($chosenLocale && $chosenLocale !== $user->locale) {
            $user->forceFill(['locale' => $chosenLocale])->save();
        }
        $effectiveLocale = \App\Support\Locale::normalize($user->locale) ?: $chosenLocale;
        if ($effectiveLocale) {
            $request->session()->put('locale', $effectiveLocale);
            \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::make('locale', $effectiveLocale, 60 * 24 * 365));
            app()->setLocale($effectiveLocale);
        }
        ActivityLogger::log('auth.login', $user->name . ' signed in as ' . $user->role, $user);

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('superadmin.dashboard'));
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            ActivityLogger::log('auth.logout', $user->name . ' signed out', $user);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('app.layout.sign_out'));
    }
}
