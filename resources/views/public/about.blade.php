@extends('layouts.public')
@section('title', 'About Us')
@section('content')
@php $biz = $site['business']; $b = $site['branding']; @endphp
<section class="pub-hero py-5"><div class="container position-relative"><h1 class="fw-bold mb-1">About {{ $biz->name }}</h1><p class="lead mb-0">{{ (app()->getLocale() !== 'en' && ! empty($b['description_sw']) ? $b['description_sw'] : $b['description']) ?: (app()->getLocale() === 'sw' ? 'Jifunze zaidi kuhusu biashara yetu na jinsi tunavyokuhudumia.' : 'Learn more about our business and how we serve you.') }}</p></div></section>
<section class="pub-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="pub-card p-4 p-lg-5">
                    <h3 class="fw-bold mb-3">Who we are</h3>
                    <div class="text-secondary" style="white-space: pre-line">{{ (app()->getLocale() !== 'en' && ! empty($b['about_text_sw']) ? $b['about_text_sw'] : $b['about_text']) ?: ((app()->getLocale() !== 'en' && ! empty($b['description_sw']) ? $b['description_sw'] : $b['description']) ?: $biz->name . (app()->getLocale() === 'sw' ? ' hutoa huduma za kitaalamu kwa watu binafsi na taasisi. Tumia tovuti yetu kuwasilisha maombi na kufuatilia maendeleo wakati wowote.' : ' provides professional services to individuals and organizations. Use our online portal to submit requests and track progress at any time.')) }}</div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="pub-card p-4">
                    <h5 class="fw-bold mb-3">Contact information</h5>
                    <ul class="list-unstyled small d-grid gap-3 mb-0">
                        @if ($b['address'])<li><i class="bi bi-geo-alt me-2 pub-text-primary"></i>{{ $b['address'] }}</li>@endif
                        @if ($b['contact_phone'])<li><i class="bi bi-telephone me-2 pub-text-primary"></i><a href="tel:{{ $b['contact_phone'] }}" class="text-decoration-none text-reset">{{ $b['contact_phone'] }}</a></li>@endif
                        @if ($b['contact_email'])<li><i class="bi bi-envelope me-2 pub-text-primary"></i><a href="mailto:{{ $b['contact_email'] }}" class="text-decoration-none text-reset">{{ $b['contact_email'] }}</a></li>@endif
                        @if ($b['whatsapp_number'])<li><i class="bi bi-whatsapp me-2 text-success"></i>{{ $b['whatsapp_number'] }}</li>@endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

