<!DOCTYPE html>
<html lang="{{ \App\Support\Locale::current() }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.auth.sign_in')) — {{ \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('partials.demo-banner')
<div class="guest-shell">
    @include('partials.language-switcher', ['class' => 'guest-lang'])
    <div class="w-100" style="max-width: 440px;">
        <div class="text-center text-white mb-4">
            <div class="guest-brand justify-content-center">
                <span class="logo-badge"><i class="bi bi-buildings"></i></span>
                <span class="fs-4">{{ \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }}</span>
            </div>
            <div class="small text-white-50 mt-1">Multi-Business Service Management Platform</div>
        </div>
        <div class="card guest-card">
            <div class="card-body p-4 p-md-5">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
        <div class="text-center text-white-50 small mt-4">
            <a href="{{ route('home') }}" class="text-white-50 text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ __('app.public.home') }}</a>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
