@php
    $biz = $business; $branding = $biz->branding; $primary = $branding->primary_color ?? '#2563eb';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $biz->name }} — Temporarily unavailable</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>:root { --pub-primary: {{ $primary }}; }</style>
</head>
<body class="pub-body d-flex align-items-center" style="min-height:100vh">
<div class="container" style="max-width: 620px;">
    <div class="card pub-form-card text-center"><div class="card-body p-5">
        <div class="brand-initial mx-auto mb-3" style="width:64px;height:64px;border-radius:16px;font-size:1.8rem;background: {{ $primary }}">{{ strtoupper(mb_substr($biz->name, 0, 1)) }}</div>
        <h1 class="h4 fw-bold">{{ $biz->name }}</h1>
        <p class="text-secondary mb-4">
            @if ($biz->status === 'suspended')
                This business account is currently unavailable. Please check back later or contact the business directly.
            @elseif ($biz->isExpired())
                Online requests for this business are temporarily paused. Please check back later or contact the business directly.
            @else
                {{ $biz->settings->maintenance_message ?: 'Online submissions are temporarily disabled. Please check back later or contact the business directly.' }}
            @endif
        </p>
        @if ($biz->phone || $biz->email)
            <div class="small text-secondary">Contact: {{ $biz->phone }} {{ $biz->phone && $biz->email ? '·' : '' }} {{ $biz->email }}</div>
        @endif
        <a href="{{ url('/') }}" class="btn btn-outline-secondary mt-4">Platform home</a>
    </div></div>
</div>
</body>
</html>
