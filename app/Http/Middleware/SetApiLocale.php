<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;

/** Resolves the interface language for API clients: X-Locale, Accept-Language, then the user's preference. */
class SetApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        $candidates = [
            $request->header('X-Locale'),
            $request->header('Accept-Language'),
            $request->user() ? $request->user()->locale : null,
            config('app.locale'),
        ];

        foreach ($candidates as $candidate) {
            $locale = Locale::normalize($candidate);
            if ($locale) {
                app()->setLocale($locale);
                break;
            }
        }

        return $next($request);
    }
}
