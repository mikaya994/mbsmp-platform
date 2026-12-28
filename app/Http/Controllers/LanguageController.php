<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LanguageController extends Controller
{
    /** Switch the interface language without logging out or losing the current page. */
    public function switch(Request $request, string $locale)
    {
        $locale = Locale::normalize($locale);
        abort_unless(Locale::isSupported($locale), 404);

        if ($request->user()) {
            $request->user()->forceFill(['locale' => $locale])->save();
        }
        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }
        app()->setLocale($locale);
        Cookie::queue(Cookie::make('locale', $locale, 60 * 24 * 365));

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'locale' => $locale]);
        }

        return redirect()->to($this->safeRedirect($request))->with('success', __('app.language.switched'));
    }

    private function safeRedirect(Request $request): string
    {
        $target = (string) $request->query('redirect', '');
        $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost();

        if ($target !== '') {
            if (strpos($target, '/') === 0 && strpos($target, '//') !== 0) {
                return $target;
            }
            $host = parse_url($target, PHP_URL_HOST);
            if ($host && $host === $appHost) {
                return $target;
            }
        }

        $previous = url()->previous();
        if ($previous && (parse_url($previous, PHP_URL_HOST) === $appHost)) {
            return $previous;
        }

        return route('home');
    }
}
