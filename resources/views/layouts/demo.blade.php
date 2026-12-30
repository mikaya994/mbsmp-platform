<!DOCTYPE html>
<html lang="{{ \App\Support\Locale::current() }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Public Demo') — {{ \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
@include('partials.demo-banner')
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container flex-wrap">
        <a class="navbar-brand fw-bold" href="{{ route('demo.index') }}"><i class="bi bi-buildings me-1"></i>{{ \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }} Demo</a>
        <div class="d-flex gap-2 py-1">
            <a class="btn btn-sm btn-outline-light" href="{{ route('demo.inbox') }}"><i class="bi bi-envelope me-1"></i>Demo Inbox</a>
            <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in</a>
        </div>
    </div>
</nav>
<main class="container pb-5">
    @include('partials.flash')
    @yield('content')
</main>
<footer class="text-center text-secondary small pb-4">Public testing environment · DEMO MODE · sample data only</footer>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
