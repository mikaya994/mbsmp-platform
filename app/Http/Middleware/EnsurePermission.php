<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                abort(403, 'You do not have permission to perform this action (' . $permission . ').');
            }
            abort(403, 'You do not have permission to access this module (' . \App\Support\Permissions::label($permission) . ').');
        }

        return $next($request);
    }
}
