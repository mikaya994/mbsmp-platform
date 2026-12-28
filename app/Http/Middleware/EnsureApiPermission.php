<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureApiPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission($permission)) {
            return response()->json([
                'message' => 'You do not have permission to perform this action (' . $permission . ').',
                'code' => 'forbidden',
                'permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
