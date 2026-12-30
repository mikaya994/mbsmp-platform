<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureApiAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->status !== 'active') {
            $user->tokens()->delete();

            return response()->json([
                'message' => $user->blockedMessage() ?: 'Your account is not active.',
                'code' => 'account_' . $user->status,
                'account_status' => $user->status,
            ], 403);
        }

        return $next($request);
    }
}
