<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureBusinessActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }
        $business = $user->business;
        if (! $business) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'No business is linked to this account.']);
        }

        SubscriptionService::syncStatus($business, true);
        $business->refresh();

        if ($business->status === 'suspended') {
            return response()->view('business.blocked', ['business' => $business, 'reason' => 'suspended'], 403);
        }

        if ($business->status === 'expired' || $business->isExpired()) {
            return response()->view('business.blocked', ['business' => $business, 'reason' => 'expired'], 403);
        }

        return $next($request);
    }
}
