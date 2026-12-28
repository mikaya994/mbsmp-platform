<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\Service;
use App\Services\SitePresenter;

class SiteController extends Controller
{
    public function landing()
    {
        $businesses = Business::with(['branding', 'settings'])
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('subscription_expires_at')->orWhereDate('subscription_expires_at', '>=', now()->toDateString());
            })
            ->orderBy('name')
            ->get();

        return view('public.landing', compact('businesses'));
    }

    private function boot(string $slug): array
    {
        $business = SitePresenter::resolvePublic($slug);
        abort_if(! $business, 404);
        $site = SitePresenter::data($business);

        return [$business, $site, SitePresenter::isAvailable($business)];
    }

    public function home(string $business)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }
        $featured = $site['services']->where('is_featured', true)->take(6)->values();
        if ($featured->isEmpty()) {
            $featured = $site['services']->take(6)->values();
        }

        return view('public.home', compact('site', 'featured'));
    }

    public function about(string $business)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        return view('public.about', compact('site'));
    }

    public function services(string $business)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        return view('public.services', compact('site'));
    }

    public function categories(string $business)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        return view('public.categories', compact('site'));
    }

    public function category(string $business, string $categorySlug)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        $category = Category::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('slug', $categorySlug)
            ->where('is_active', true)
            ->where('is_visible', true)
            ->firstOrFail();

        $children = $category->children()->where('is_active', true)->where('is_visible', true)->get();
        $services = Service::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('category_id', $category->id)
            ->where('is_active', true)
            ->with('form')
            ->orderBy('sort_order')->orderBy('name')->get();

        return view('public.category', compact('site', 'category', 'children', 'services'));
    }

    public function service(string $business, string $serviceSlug)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        $service = Service::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('slug', $serviceSlug)
            ->where('is_active', true)
            ->with(['category', 'form'])
            ->firstOrFail();

        if (! $service->category || ! $service->category->is_active || ! $service->category->is_visible) {
            abort(404);
        }

        return view('public.service', compact('site', 'service'));
    }

    public function contact(string $business)
    {
        [$biz, $site, $available] = $this->boot($business);
        if (! $available) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        return view('public.contact', compact('site'));
    }
}
