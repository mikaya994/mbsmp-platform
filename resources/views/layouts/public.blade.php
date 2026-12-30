@php
    $biz = $site['business'];
    $b = $site['branding'];
    $isPreview = $site['isPreview'] ?? false;
    $fontMap = [
        'system' => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
        'inter' => 'Inter, "Segoe UI", system-ui, Arial, sans-serif',
        'serif' => 'Georgia, Cambria, "Times New Roman", serif',
        'mono' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
        'rounded' => 'ui-rounded, "Segoe UI", "Trebuchet MS", system-ui, sans-serif',
    ];
    $font = $fontMap[$b['font_family'] ?? 'system'] ?? $fontMap['system'];
    $base = $site['baseUrl'];
    $navUrl = function ($name, $params = []) use ($biz, $isPreview) {
        return $isPreview ? '#' : route('site.' . $name, array_merge([$biz->slug], $params));
    };
    $whatsappDigits = preg_replace('/\D+/', '', (string) ($b['whatsapp_number'] ?? ''));
    $locale = \App\Support\Locale::current();
    // Localized branding text with graceful fallback to the base language.
    $bt = function ($key) use ($b, $locale) {
        if ($locale !== 'en' && ! empty($b[$key . '_' . $locale])) {
            return $b[$key . '_' . $locale];
        }
        return $b[$key] ?? null;
    };
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $biz->name) — {{ $biz->name }}</title>
    <meta name="description" content="{{ $site['settings']->meta_description ?? ($b['description'] ?? $biz->name) }}">
    @if (! empty($b['favicon']))
        <link rel="icon" href="{{ asset($b['favicon']) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root {
            --pub-primary: {{ $b['primary_color'] ?: '#2563eb' }};
            --pub-secondary: {{ $b['secondary_color'] ?: '#0f172a' }};
            --pub-bg: {{ $b['background_color'] ?: '#f8fafc' }};
            --pub-font: {{ $font }};
        }
        .pub-body { font-family: var(--pub-font); }
    </style>
    @stack('styles')
</head>
<body class="pub-body">
@include('partials.demo-banner')
@if ($isPreview)
    <div class="pub-preview-banner">
        <i class="bi bi-eye me-1"></i><strong>{{ __('app.public.preview_mode') }}</strong> — {{ __('app.public.preview_note') }}
        <a href="{{ route('admin.branding.edit') }}" class="ms-2 fw-semibold text-decoration-underline">{{ __('app.public.back_to_branding') }}</a>
    </div>
@endif
<nav class="navbar navbar-expand-lg pub-navbar sticky-top py-2">
    <div class="container">
        <a class="navbar-brand" href="{{ $isPreview ? route('admin.branding.preview') : $navUrl('home') }}">
            @if (! empty($b['logo']))
                <img src="{{ asset($b['logo']) }}" alt="{{ $biz->name }}" class="brand-logo">
            @else
                <span class="brand-initial">{{ strtoupper(mb_substr($biz->name, 0, 1)) }}</span>
            @endif
            <span>{{ $biz->name }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="pubNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.home') ? 'active' : '' }}" href="{{ $navUrl('home') }}">{{ __('app.public.home') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.about') ? 'active' : '' }}" href="{{ $navUrl('about') }}">{{ __('app.public.about') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.services') ? 'active' : '' }}" href="{{ $navUrl('services') }}">{{ __('app.public.services') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.categories') ? 'active' : '' }}" href="{{ $navUrl('categories') }}">{{ __('app.public.categories') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.contact') ? 'active' : '' }}" href="{{ $navUrl('contact') }}">{{ __('app.public.contact') }}</a></li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-sm pub-btn-outline px-3" href="{{ $navUrl('track') }}"><i class="bi bi-search me-1"></i>{{ __('app.public.track') }}</a>
                </li>
                <li class="nav-item ms-lg-2">@include('partials.language-switcher')</li>
            </ul>
        </div>
    </div>
</nav>

@yield('content')

<footer class="pub-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <h5 class="text-white fw-bold mb-2">{{ $biz->name }}</h5>
                <p class="mb-2 small">{{ $bt('description') ?: $biz->name . ' — ' . __('app.public.footer_tagline') }}</p>
                @if (! empty($bt('footer_text')))<p class="small mb-0">{{ $bt('footer_text') }}</p>@endif
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="text-white text-uppercase small fw-bold mb-3">{{ __('app.public.quick_links') }}</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><a href="{{ $navUrl('home') }}">{{ __('app.public.home') }}</a></li>
                    <li><a href="{{ $navUrl('about') }}">{{ __('app.public.about') }}</a></li>
                    <li><a href="{{ $navUrl('services') }}">{{ __('app.public.services') }}</a></li>
                    <li><a href="{{ $navUrl('track') }}">{{ __('app.public.track_your') }}</a></li>
                    <li><a href="{{ $navUrl('contact') }}">{{ __('app.public.contact_us') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="text-white text-uppercase small fw-bold mb-3">{{ __('app.public.contact') }}</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    @if (! empty($b['address']))<li><i class="bi bi-geo-alt me-2"></i>{{ $b['address'] }}</li>@endif
                    @if (! empty($b['contact_phone']))<li><i class="bi bi-telephone me-2"></i><a href="tel:{{ $b['contact_phone'] }}">{{ $b['contact_phone'] }}</a></li>@endif
                    @if (! empty($b['contact_email']))<li><i class="bi bi-envelope me-2"></i><a href="mailto:{{ $b['contact_email'] }}">{{ $b['contact_email'] }}</a></li>@endif
                </ul>
                <div class="d-flex gap-3 mt-3 fs-5">
                    @foreach (($b['social_links'] ?? []) as $network => $link)
                        @if ($link)
                            <a href="{{ $link }}" target="_blank" rel="noopener" title="{{ ucfirst($network) }}"><i class="bi bi-{{ in_array($network, ['website'], true) ? 'globe' : ($network === 'twitter' ? 'twitter-x' : ($network === 'facebook' ? 'facebook' : ($network === 'instagram' ? 'instagram' : ($network === 'linkedin' ? 'linkedin' : ($network === 'tiktok' ? 'tiktok' : 'link-45deg'))))) }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small">
            <span>&copy; {{ date('Y') }} {{ $biz->name }}.</span>
            <span>Powered by {{ \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }}</span>
        </div>
    </div>
</footer>

@if ($whatsappDigits && ! $isPreview)
    <a class="pub-whatsapp" target="_blank" rel="noopener" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode('Hello ' . $biz->name . ', I would like to make a request.') }}" title="Chat on WhatsApp"><i class="bi bi-whatsapp"></i></a>
@endif

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
