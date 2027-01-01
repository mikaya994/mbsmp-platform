@php $platformName = \App\Models\PlatformSetting::get('platform_name', 'MBSMP'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $platformName }} — Multi-Business Service Management Platform</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="pub-body">
<nav class="navbar pub-navbar py-3">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}"><span class="brand-initial"><i class="bi bi-buildings"></i></span><span>{{ $platformName }}</span></a>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('admin.tickets.index') }}" class="btn btn-sm btn-link text-decoration-none d-none">Support</a>
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-in-right me-1"></i>Staff / Admin login</a>
        </div>
    </div>
</nav>
<header class="pub-hero" style="--pub-primary: #2563eb;">
    <div class="container position-relative">
        <span class="badge bg-light text-primary mb-3 px-3 py-2 rounded-pill">{{ \App\Models\PlatformSetting::get('platform_tagline', 'One platform. Many businesses.') }}</span>
        <h1 class="display-5 fw-bold mb-3" style="max-width: 720px;">Request services online, upload documents and track progress — without creating an account.</h1>
        <p class="lead mb-4" style="max-width: 620px;">Choose a business below to browse its service categories and submit a request. Every request gets a unique reference number you can track at any time.</p>
        <a href="#businesses" class="btn btn-light btn-lg px-4 fw-semibold"><i class="bi bi-arrow-down-circle me-1"></i>Browse businesses</a>
    </div>
</header>
<section class="pub-section" id="businesses">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div><h2 class="fw-bold mb-1">Available businesses</h2><p class="text-secondary mb-0">Each business has its own branded service portal.</p></div>
            <span class="badge bg-light text-dark border fs-6">{{ $businesses->count() }} active</span>
        </div>
        <div class="row g-4">
            @forelse ($businesses as $biz)
                @php $b = $biz->branding; @endphp
                <div class="col-md-6 col-lg-4">
                    <a href="{{ url('/' . $biz->slug) }}" class="text-decoration-none text-reset">
                        <div class="pub-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                @if ($b && $b->logo)<img src="{{ asset($b->logo) }}" alt="" style="max-height:52px;max-width:120px;object-fit:contain">@else<span class="brand-initial" style="width:52px;height:52px;border-radius:14px;font-size:1.4rem;background:{{ $b->primary_color ?? '#2563eb' }}">{{ strtoupper(mb_substr($biz->name, 0, 1)) }}</span>@endif
                                <div><div class="fw-bold">{{ $biz->name }}</div><div class="small text-secondary">{{ $biz->address ?: 'Online service portal' }}</div></div>
                            </div>
                            <p class="small text-secondary mb-3">{{ \Illuminate\Support\Str::limit($b && $b->description ? $b->description : 'Browse services, submit a request and track its progress.', 110) }}</p>
                            <span class="fw-semibold small" style="color: {{ $b->primary_color ?? '#2563eb' }}">Open website <i class="bi bi-arrow-right ms-1"></i></span>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12"><div class="card shadow-soft"><div class="empty-state"><i class="bi bi-buildings"></i><h5>No active businesses yet</h5><p class="mb-0">Check back soon.</p></div></div></div>
            @endforelse
        </div>
    </div>
</section>
<footer class="pub-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2 small">
        <span>&copy; {{ date('Y') }} {{ $platformName }}. All rights reserved.</span>
        <span>Business owners and staff: <a href="{{ route('login') }}">sign in here</a> · <a href="{{ route('download.android') }}">Android app (APK)</a>.</span>
    </div>
</footer>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
