<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $reason === 'suspended' ? 'Account Suspended' : 'Subscription Expired' }} — {{ $business->name }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest-shell">
<div class="card guest-card" style="max-width: 560px;">
    <div class="card-body p-4 p-md-5 text-center">
        <div class="mx-auto mb-3 d-grid place-items-center" style="width:72px;height:72px;border-radius:50%;display:grid;place-items:center;background:{{ $reason === 'suspended' ? 'rgba(220,38,38,.12);color:#dc2626' : 'rgba(217,119,6,.14);color:#d97706' }};font-size:2rem;">
            <i class="bi {{ $reason === 'suspended' ? 'bi-slash-circle' : 'bi-hourglass-split' }}"></i>
        </div>
        <h1 class="h4 fw-bold">{{ $reason === 'suspended' ? 'Business account suspended' : 'Business subscription expired' }}</h1>
        <p class="text-secondary">
            @if ($reason === 'suspended')
                <strong>{{ $business->name }}</strong> has been suspended by the platform administrator. Your records, files and history are safely preserved.
            @else
                The subscription for <strong>{{ $business->name }}</strong> expired on
                <strong>{{ $business->subscription_expires_at ? $business->subscription_expires_at->format('M d, Y') : '—' }}</strong>.
                Your records, files and history are safely preserved.
            @endif
        </p>
        <p class="text-secondary small mb-4">
            Dashboard access and public customer submissions are paused until the subscription is renewed or the account is reactivated.
            Please contact the platform administrator.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-primary"><i class="bi bi-box-arrow-right me-1"></i>Sign out</button></form>
            <a href="{{ url('/') }}" class="btn btn-outline-secondary">Platform home</a>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
