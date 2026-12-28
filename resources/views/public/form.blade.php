@extends('layouts.public')
@section('title', $form->localized('title'))
@section('content')
@php
    $biz = $site['business'];
    $schema = \App\Services\FormEngine::exportSchema($form);
    $theme = $schema['appearance']['theme_color'] ?? '#2563eb';
@endphp
<section class="pub-section" style="padding-top: 2.2rem;">
    <div class="container" style="max-width: 860px;">
        @if ($form->service)
            <nav class="small mb-3"><a href="{{ route('site.service', [$biz->slug, $form->service->slug]) }}" class="text-decoration-none text-secondary"><i class="bi bi-arrow-left me-1"></i>{{ $form->service->localized('name') }}</a></nav>
        @endif
        <div class="card pub-form-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="fw-bold h3 mb-1">{{ $form->localized('title') }}</h1>
                @if ($form->localized('description'))<p class="text-secondary">{{ $form->localized('description') }}</p>@endif
                @if ($form->category)<span class="badge bg-light text-dark border mb-3">{{ $form->category->localized('name') }}</span>@endif

                <form method="POST" action="{{ route('site.form.submit', [$biz->slug, $form->slug]) }}" enctype="multipart/form-data" id="dynamicForm" novalidate>
                    @csrf
                    <h6 class="fw-bold text-uppercase small text-secondary border-bottom pb-2 mb-3">{{ __('app.common.your_details') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="cust_name">{{ __('app.common.your_name') }} <span class="required-star">*</span></label>
                            <input id="cust_name" name="customer[name]" value="{{ old('customer.name') }}" class="form-control @error('customer.name') is-invalid @enderror" required maxlength="150" placeholder="{{ __('app.common.full_name_ph') }}">
                            @error('customer.name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="cust_phone">{{ __('app.common.phone_number') }} <span class="required-star">*</span></label>
                            <input id="cust_phone" name="customer[phone]" value="{{ old('customer.phone') }}" class="form-control @error('customer.phone') is-invalid @enderror" required maxlength="40" placeholder="e.g. +255 712 345 678">
                            @error('customer.phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('app.common.phone_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="cust_email">{{ __('app.common.email_address') }}</label>
                            <input type="email" id="cust_email" name="customer[email]" value="{{ old('customer.email') }}" class="form-control @error('customer.email') is-invalid @enderror" maxlength="190" placeholder="you@email.com">
                            @error('customer.email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    @include('public.partials.form-fields', ['schema' => $schema])

                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-light btn-lg d-none" id="prevStep"><i class="bi bi-arrow-left me-1"></i>{{ __('app.common.previous') }}</button>
                        <button type="button" class="btn btn-lg pub-btn-primary flex-grow-1 d-none" id="nextStep">{{ __('app.common.next') }}<i class="bi bi-arrow-right ms-1"></i></button>
                        <button type="submit" class="btn btn-lg pub-btn-primary flex-grow-1 fw-semibold" id="submitBtn" style="background: {{ $theme }}; border-color: {{ $theme }}"><i class="bi bi-send me-1"></i>{{ $form->localized('submit_label') ?: __('app.public.track') }}</button>
                    </div>
                    <div class="form-text text-center mt-2">{{ __('app.common.submit_note') }}</div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/form-render.js') }}"></script>
@endpush

