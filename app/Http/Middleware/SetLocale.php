<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    /**
     * Resolve the interface language: signed-in user preference first, then the
     * session (guests / customer portals), then the long-lived cookie.
     */
    public function handle(Request $request, Closure $next)
    {
        $candidates = [];

        if ($request->user()) {
            $candidates[] = $request->user()->locale;
        }
        if ($request->hasSession()) {
            $candidates[] = $request->session()->get('locale');
        }
        $candidates[] = $request->cookie('locale');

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
