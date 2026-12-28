<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureApiRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'This action is not available for your role.',
                'code' => 'forbidden',
            ], 403);
        }

        return $next($request);
    }
}
