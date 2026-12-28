@extends('layouts.public')
@section('title', 'Contact Us')
@section('content')
@php $biz = $site['business']; $b = $site['branding']; $wa = preg_replace('/\D+/', '', (string) ($b['whatsapp_number'] ?? '')); @endphp
<section class="pub-hero py-5"><div class="container position-relative"><h1 class="fw-bold mb-1">Contact Us</h1><p class="lead mb-0">We are here to help — reach us through any of the channels below.</p></div></section>
<section class="pub-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6 col-lg-3"><div class="pub-card p-4 h-100 text-center"><div class="card-icon mx-auto mb-3"><i class="bi bi-geo-alt"></i></div><h6 class="fw-bold">Visit us</h6><p class="small text-secondary mb-0">{{ $b['address'] ?: 'Address not provided' }}</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="pub-card p-4 h-100 text-center"><div class="card-icon mx-auto mb-3"><i class="bi bi-telephone"></i></div><h6 class="fw-bold">Call us</h6><p class="small text-secondary mb-0">{{ $b['contact_phone'] ?: 'Phone not provided' }}</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="pub-card p-4 h-100 text-center"><div class="card-icon mx-auto mb-3"><i class="bi bi-envelope"></i></div><h6 class="fw-bold">Email us</h6><p class="small text-secondary mb-0 text-break">{{ $b['contact_email'] ?: 'Email not provided' }}</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="pub-card p-4 h-100 text-center"><div class="card-icon mx-auto mb-3"><i class="bi bi-whatsapp"></i></div><h6 class="fw-bold">WhatsApp</h6><p class="small text-secondary mb-2">{{ $b['whatsapp_number'] ?: 'Not provided' }}</p>@if ($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-success">Chat now</a>@endif</div></div>
        </div>
        <div class="pub-card p-4 mt-4 text-center">
            <h5 class="fw-bold">Prefer to make a request online?</h5>
            <p class="text-secondary small mb-3">Browse our services, fill a request form and track progress with your reference number.</p>
            <a href="{{ route('site.services', $biz->slug) }}" class="btn pub-btn-primary px-4 me-2">Browse services</a>
            <a href="{{ route('site.track', $biz->slug) }}" class="btn btn-outline-secondary px-4">Track a request</a>
        </div>
    </div>
</section>
@endsection
