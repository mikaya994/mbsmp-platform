<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Public demo safety net: demo accounts can explore the app but may not
 * delete important records, change critical platform/business settings,
 * or touch non-demo (production) records.
 */
class DemoGuard
{
    private const BLOCKED_ROUTES = [
        'admin.settings.update',
        'superadmin.settings.update',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! $user->isDemo()) {
            return $next($request);
        }

        if ($request->isMethod('DELETE')) {
            return $this->deny($request, 'Demo mode: deleting records is disabled in the public demo. Use "Reset Demo Data" after testing.');
        }

        $route = $request->route() ? $request->route()->getName() : null;
        if ($route && in_array($route, self::BLOCKED_ROUTES, true)) {
            return $this->deny($request, 'Demo mode: critical settings are read-only for demo accounts.');
        }

        // A demo Super Admin must never reach production (non-demo) businesses or users.
        if ($user->isSuperAdmin() && $user->isDemo()) {
            foreach (['business' => \App\Models\Business::class, 'user' => \App\Models\User::class] as $param => $modelClass) {
                $paramValue = $request->route($param);
                if ($paramValue instanceof $modelClass && ! $paramValue->is_demo) {
                    abort(404);
                }
                if (is_numeric($paramValue) && class_exists($modelClass)) {
                    $record = $modelClass::withoutGlobalScopes()->find($paramValue);
                    if ($record && ! $record->is_demo) {
                        abort(404);
                    }
                }
            }
        }

        return $next($request);
    }

    private function deny(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }
        abort(403, $message);
    }
}
