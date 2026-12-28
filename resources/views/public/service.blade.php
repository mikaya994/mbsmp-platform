@extends('layouts.public')
@section('title', $service->localized('name'))
@section('content')
@php
    $biz = $site['business'];
    $form = $service->form;
    $formReady = $form && $form->isPublished() && $form->availabilityState() === 'open';
@endphp
<section class="pub-hero py-5"><div class="container position-relative">
    <nav class="small mb-2">
        <a href="{{ route('site.categories', $biz->slug) }}" class="text-white-50 text-decoration-none">Categories</a> <span class="text-white-50">/</span>
        @if ($service->category)<a href="{{ route('site.category', [$biz->slug, $service->category->slug]) }}" class="text-white-50 text-decoration-none">{{ $service->category->localized('name') }}</a> <span class="text-white-50">/</span>@endif
        {{ $service->localized('name') }}
    </nav>
    <h1 class="fw-bold mb-1">{{ $service->localized('name') }}</h1>
    <p class="lead mb-0">{{ $service->category->localized('name') ?? '' }}</p>
</div></section>
<section class="pub-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="pub-card p-4 p-lg-5">
                    <h4 class="fw-bold mb-3">Service details</h4>
                    <div class="text-secondary" style="white-space: pre-line">{{ $service->localized('description') ?: 'Contact us for more information about this service.' }}</div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="pub-card p-4">
                    <h5 class="fw-bold mb-3">Request this service</h5>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Price</span><strong>{{ $service->price !== null ? (($site['settings']->currency ?? '') . ' ' . number_format((float) $service->price, 2)) : 'On request' }}</strong></div>
                    @if ($service->duration)<div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Duration</span><strong>{{ $service->duration }}</strong></div>@endif
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Category</span><strong>{{ $service->category->localized('name') ?? '—' }}</strong></div>
                    <div class="d-grid gap-2 mt-3">
                        @if ($formReady)
                            <a href="{{ route('site.form.show', [$biz->slug, $form->slug]) }}" class="btn pub-btn-primary btn-lg fw-semibold"><i class="bi bi-file-earmark-text me-1"></i>Open request form</a>
                        @elseif ($form && $form->isPublished())
                            <div class="alert alert-warning small mb-0">The request form for this service is not currently accepting submissions.</div>
                        @else
                            <div class="alert alert-light border small mb-0">Online request form coming soon — please contact us to request this service.</div>
                        @endif
                        <a href="{{ route('site.contact', $biz->slug) }}" class="btn btn-outline-secondary">Contact us</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

