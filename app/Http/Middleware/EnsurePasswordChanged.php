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
        if ($user && $user->must_change_password) {
            $allowed = $user->isSuperAdmin()
                ? ($request->routeIs('superadmin.account.password.*') || $request->routeIs('superadmin.account.password') || $request->routeIs('logout') || $request->routeIs('superadmin.account.edit') || $request->routeIs('superadmin.account.update'))
                : ($request->routeIs('admin.password.*') || $request->routeIs('admin.account.password') || $request->routeIs('logout') || $request->routeIs('admin.account.edit') || $request->routeIs('admin.account.update'));

            if (! $allowed) {
                return $user->isSuperAdmin()
                    ? redirect()->route('superadmin.account.password.edit')->with('warning', 'Please set a new password before continuing.')
                    : redirect()->route('admin.password.edit')->with('warning', 'Please set a new password before continuing.');
            }
        }

        return $next($request);
    }
}
