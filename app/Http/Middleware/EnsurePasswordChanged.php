<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $user->must_change_password
            && ! $request->routeIs('admin.password.*')
            && ! $request->routeIs('logout')) {
            return redirect()->route('admin.password.edit')
                ->with('warning', 'Please set a new password before continuing.');
        }

        return $next($request);
    }
}
