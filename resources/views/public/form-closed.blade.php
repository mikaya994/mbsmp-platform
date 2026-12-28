@extends('layouts.public')
@section('title', $form->title)
@section('content')
@php $biz = $site['business']; @endphp
<section class="pub-section">
    <div class="container" style="max-width: 640px;">
        <div class="card pub-form-card"><div class="card-body p-5 text-center">
            <div class="card-icon mx-auto mb-3"><i class="bi bi-calendar-x"></i></div>
            <h1 class="h4 fw-bold">{{ $form->title }}</h1>
            @if ($state === 'not_yet')
                <p class="text-secondary">This request form opens on <strong>{{ $form->available_from ? $form->available_from->format('M d, Y') : '—' }}</strong>. Please come back then.</p>
            @else
                <p class="text-secondary">This request form is no longer accepting submissions @if ($form->expires_at) (closed {{ $form->expires_at->format('M d, Y') }}) @endif. Please contact us for assistance.</p>
            @endif
            <a href="{{ route('site.contact', $biz->slug) }}" class="btn pub-btn-primary">Contact us</a>
            <a href="{{ route('site.home', $biz->slug) }}" class="btn btn-light">Back to home</a>
        </div></div>
    </div>
</section>
@endsection
