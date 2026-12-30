@php
    $__demoEnabled = \App\Services\DemoService::enabled();
    $__demoUser = auth()->user();
    $__showDemoBanner = $__demoEnabled || ($__demoUser && $__demoUser->isDemo());
@endphp
@if ($__showDemoBanner)
    <div class="bg-warning text-dark text-center fw-bold py-1 px-2 small no-print demo-mode-banner" role="status" style="letter-spacing:.03em">
        <i class="bi bi-cone-striped me-1"></i>DEMO MODE — sample data only. No real business records are shown.
        @if (! request()->routeIs('demo.*'))
            <a class="ms-2 text-dark text-decoration-underline" href="{{ route('demo.index') }}">Demo guide &amp; accounts</a>
        @endif
    </div>
@endif
