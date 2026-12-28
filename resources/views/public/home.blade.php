@extends('layouts.public')
@section('title', 'Home')
@section('content')
@php
    $biz = $site['business']; $b = $site['branding'];
    $locale = \App\Support\Locale::current();
    $bt = function ($key) use ($b, $locale) { return ($locale !== 'en' && ! empty($b[$key . '_' . $locale])) ? $b[$key . '_' . $locale] : ($b[$key] ?? null); };
    $heroText = $bt('welcome_message') ?: ($locale === 'sw' ? 'Karibu ' . $biz->name : 'Welcome to ' . $biz->name);
    $activeCategories = $site['categories']->take(8);
    $allServices = $site['services'];
@endphp
<section class="pub-hero" @if (! empty($b['banner'])) style="background: linear-gradient(135deg, rgba(15,23,42,.82), rgba(15,23,42,.55)), url('{{ asset($b['banner']) }}') center/cover no-repeat;" @endif>
    <div class="container position-relative">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge bg-white bg-opacity-25 text-white mb-3 px-3 py-2 rounded-pill"><i class="bi bi-lightning-charge me-1"></i>Fast online service requests</span>
                <h1 class="display-5 fw-bold mb-3">{{ $heroText }}</h1>
                <p class="lead mb-4">{{ $bt('description') ?: ($locale === 'sw' ? 'Chagua huduma, jaza fomu ya ombi, pakia nyaraka zako na ufuatilie maendeleo kwa nambari ya kumbukumbu.' : 'Choose a service, fill the request form, upload your documents and track progress with a unique reference number.') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $site['isPreview'] ? '#' : route('site.services', $biz->slug) }}" class="btn btn-light btn-lg px-4 fw-semibold"><i class="bi bi-grid me-1"></i>{{ __('app.public.services') }}</a>
                    <a href="{{ $site['isPreview'] ? '#' : route('site.track', $biz->slug) }}" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-search me-1"></i>{{ __('app.public.track_your') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($activeCategories->isNotEmpty())
<section class="pub-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold mb-1">Browse Service Categories</h2>
            <p class="text-secondary mb-0">Pick a category to see the available services and request forms.</p>
        </div>
        <div class="row g-3">
            @foreach ($activeCategories as $cat)
                <div class="col-6 col-lg-3">
                    <a class="pub-cat-card" href="{{ $site['isPreview'] ? '#' : route('site.category', [$biz->slug, $cat->slug]) }}">
                        <span class="cat-icon"><i class="bi {{ $cat->icon ?: 'bi-folder2-open' }}"></i></span>
                        <span><span class="fw-semibold d-block">{{ $cat->localized('name') }}</span><span class="small text-secondary">{{ $cat->children->count() }} subcategor{{ $cat->children->count() === 1 ? 'y' : 'ies' }}</span></span>
                    </a>
                </div>
            @endforeach
        </div>
        @if ($site['categories']->count() > 8)
            <div class="text-center mt-4"><a href="{{ $site['isPreview'] ? '#' : route('site.categories', $biz->slug) }}" class="btn btn-outline-primary">View all categories</a></div>
        @endif
    </div>
</section>
@endif

@if ($featured->isNotEmpty())
<section class="pub-section pub-section-alt">
    <div class="container">
        <div class="text-center mb-5"><h2 class="fw-bold mb-1">Featured Services</h2><p class="text-secondary mb-0">Popular requests handled by {{ $biz->name }}.</p></div>
        <div class="row g-4">
            @foreach ($featured as $service)
                <div class="col-md-6 col-lg-4">
                    <div class="pub-card p-4">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <span class="card-icon"><i class="bi {{ $service->icon ?: 'bi-tools' }}"></i></span>
                            @if ($service->price !== null)<span class="badge bg-light text-dark border">{{ $site['settings']->currency ?? '' }} {{ number_format((float) $service->price, 0) }}</span>@endif
                        </div>
                        <h5 class="fw-bold">{{ $service->localized('name') }}</h5>
                        <p class="small text-secondary">{{ \Illuminate\Support\Str::limit($service->localized('description'), 120) }}</p>
                        <a href="{{ $site['isPreview'] ? '#' : route('site.service', [$biz->slug, $service->slug]) }}" class="fw-semibold small text-decoration-none pub-text-primary">View details <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="pub-section">
    <div class="container">
        <div class="text-center mb-5"><h2 class="fw-bold mb-1">How It Works</h2><p class="text-secondary mb-0">No account needed — just three simple steps.</p></div>
        <div class="row g-4 text-center">
            <div class="col-md-4"><div class="p-4"><div class="card-icon mx-auto mb-3"><i class="bi bi-hand-index-thumb"></i></div><h5 class="fw-bold">1. Choose a service</h5><p class="text-secondary small mb-0">Browse the categories and open the service you need.</p></div></div>
            <div class="col-md-4"><div class="p-4"><div class="card-icon mx-auto mb-3"><i class="bi bi-ui-checks"></i></div><h5 class="fw-bold">2. Fill the request form</h5><p class="text-secondary small mb-0">Answer the questions and upload your supporting documents.</p></div></div>
            <div class="col-md-4"><div class="p-4"><div class="card-icon mx-auto mb-3"><i class="bi bi-search"></i></div><h5 class="fw-bold">3. Track your request</h5><p class="text-secondary small mb-0">Use your reference number and phone number to follow progress and download completed work.</p></div></div>
        </div>
    </div>
</section>

<section class="pub-section pub-section-alt">
    <div class="container">
        <div class="rounded-4 p-4 p-lg-5 text-white d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: linear-gradient(135deg, var(--pub-primary), var(--pub-secondary));">
            <div>
                <h3 class="fw-bold mb-1">Ready to make a request?</h3>
                <p class="mb-0 opacity-75">Browse our services or contact us directly — we are happy to help.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ $site['isPreview'] ? '#' : route('site.services', $biz->slug) }}" class="btn btn-light btn-lg fw-semibold">Start a request</a>
                <a href="{{ $site['isPreview'] ? '#' : route('site.contact', $biz->slug) }}" class="btn btn-outline-light btn-lg">Contact us</a>
            </div>
        </div>
    </div>
</section>
@endsection

