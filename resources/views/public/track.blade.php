@extends('layouts.public')
@section('title', __('app.public.track_title'))
@section('content')
@php $biz = $site['business']; $b = $site['branding']; @endphp
<section class="pub-section">
    <div class="container" style="max-width: 640px;">
        <div class="card pub-form-card"><div class="card-body p-4 p-md-5">
            <div class="card-icon mb-3"><i class="bi bi-search"></i></div>
            <h1 class="h3 fw-bold mb-1">{{ __('app.public.track_title') }}</h1>
            <p class="text-secondary">{{ __('app.public.track_lead') }}</p>
            <form method="POST" action="{{ route('site.track.submit', $biz->slug) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="reference">{{ __('app.public.reference') }}</label>
                    <input id="reference" name="reference" value="{{ old('reference') }}" class="form-control form-control-lg copy-field" placeholder="e.g. ACC-{{ date('Y') }}-00001" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold" for="phone">{{ __('app.public.phone') }}</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" class="form-control form-control-lg" placeholder="e.g. +255 712 345 678" required>
                </div>
                <button class="btn pub-btn-primary btn-lg w-100 fw-semibold"><i class="bi bi-search me-1"></i>{{ __('app.public.track_btn') }}</button>
            </form>
            <div class="small text-secondary mt-3">{{ __('app.public.reference_note') }} <strong>{{ \App\Services\ReferenceNumberService::prefixFor($biz) }}-{{ date('Y') }}-00001</strong></div>
        </div></div>
    </div>
</section>
@endsection
