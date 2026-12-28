@extends('layouts.public')
@section('title', 'Our Services')
@section('content')
@php $biz = $site['business']; $services = $site['services']; @endphp
<section class="pub-hero py-5"><div class="container position-relative"><h1 class="fw-bold mb-1">Our Services</h1><p class="lead mb-0">Browse everything we offer and start your request online.</p></div></section>
<section class="pub-section">
    <div class="container">
        @forelse ($services->groupBy(fn ($s) => $s->category ? $s->category->localized('name') : 'Other') as $categoryName => $group)
            <h4 class="fw-bold mb-3"><i class="bi bi-folder2-open me-2 pub-text-primary"></i>{{ $categoryName }}</h4>
            <div class="row g-4 mb-5">
                @foreach ($group as $service)
                    <div class="col-md-6 col-lg-4">
                        <div class="pub-card p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="card-icon"><i class="bi {{ $service->icon ?: 'bi-tools' }}"></i></span>
                                @if ($service->price !== null)<span class="badge bg-light text-dark border">{{ $site['settings']->currency ?? '' }} {{ number_format((float) $service->price, 0) }}</span>@endif
                            </div>
                            <h5 class="fw-bold">{{ $service->localized('name') }}</h5>
                            <p class="small text-secondary">{{ \Illuminate\Support\Str::limit($service->localized('description'), 110) }}</p>
                            @if ($service->duration)<div class="small text-secondary mb-2"><i class="bi bi-clock me-1"></i>{{ $service->duration }}</div>@endif
                            <a href="{{ $site['isPreview'] ? '#' : route('site.service', [$biz->slug, $service->slug]) }}" class="btn btn-sm pub-btn-primary">View &amp; request</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="card shadow-soft"><div class="empty-state"><i class="bi bi-tools"></i><h5>No services published yet</h5><p class="mb-0">Please check back soon or contact us.</p></div></div>
        @endforelse
    </div>
</section>
@endsection

