<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Logs out accounts that were blocked, suspended, disabled, or whose sessions were revoked. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        if ($user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => $user->blockedMessage() ?: 'Your account is not active.']);
        }

        if ($user->session_revoked_at) {
            $issued = (int) $request->session()->get('session_issued_at', 0);
            if ($issued < $user->session_revoked_at->timestamp) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['login' => 'Your session ended because your account security changed. Please sign in again.']);
            }
        }

        return $next($request);
    }
}
