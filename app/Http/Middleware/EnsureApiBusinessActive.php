<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;

/** Blocks business API access when the tenant is suspended or expired (data is preserved). */
class EnsureApiBusinessActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $business = $user ? $user->business : null;

        if (! $business) {
            return response()->json([
                'message' => 'No business is linked to this account.',
                'code' => 'no_business',
            ], 403);
        }

        SubscriptionService::syncStatus($business, true);
        $business->refresh();

        if ($business->status === 'suspended') {
            return response()->json([
                'message' => 'This business account is suspended. Contact the platform administrator.',
                'code' => 'business_suspended',
                'business_status' => 'suspended',
            ], 403);
        }

        if ($business->status === 'expired' || $business->isExpired()) {
            return response()->json([
                'message' => 'This business subscription has expired. Contact the platform administrator to renew access.',
                'code' => 'business_expired',
                'business_status' => 'expired',
            ], 403);
        }

        return $next($request);
    }
}
