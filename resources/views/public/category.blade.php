@extends('layouts.public')
@section('title', $category->localized('name'))
@section('content')
@php $biz = $site['business']; @endphp
<section class="pub-hero py-5"><div class="container position-relative">
    <nav class="small mb-2"><a href="{{ route('site.categories', $biz->slug) }}" class="text-white-50 text-decoration-none">Categories</a> <span class="text-white-50">/</span> {{ $category->localized('name') }}</nav>
    <h1 class="fw-bold mb-1"><i class="bi {{ $category->icon ?: 'bi-folder2-open' }} me-2"></i>{{ $category->localized('name') }}</h1>
    @if ($category->localized('description'))<p class="lead mb-0">{{ $category->localized('description') }}</p>@endif
</div></section>
<section class="pub-section">
    <div class="container">
        @if ($children->isNotEmpty())
            <h4 class="fw-bold mb-3">Subcategories</h4>
            <div class="d-flex flex-wrap gap-2 mb-5">
                @foreach ($children as $child)
                    <a href="{{ route('site.category', [$biz->slug, $child->slug]) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3"><i class="bi {{ $child->icon ?: 'bi-folder' }} me-1"></i>{{ $child->localized('name') }}</a>
                @endforeach
            </div>
        @endif
        <h4 class="fw-bold mb-3">Services in {{ $category->localized('name') }}</h4>
        <div class="row g-4">
            @forelse ($services as $service)
                <div class="col-md-6 col-lg-4">
                    <div class="pub-card p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="card-icon"><i class="bi {{ $service->icon ?: 'bi-tools' }}"></i></span>
                            @if ($service->price !== null)<span class="badge bg-light text-dark border">{{ $site['settings']->currency ?? '' }} {{ number_format((float) $service->price, 0) }}</span>@endif
                        </div>
                        <h5 class="fw-bold">{{ $service->localized('name') }}</h5>
                        <p class="small text-secondary">{{ \Illuminate\Support\Str::limit($service->localized('description'), 110) }}</p>
                        <a href="{{ route('site.service', [$biz->slug, $service->slug]) }}" class="btn btn-sm pub-btn-primary">View &amp; request</a>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="card shadow-soft"><div class="empty-state py-4"><i class="bi bi-tools"></i><h5>No services listed directly in this category</h5><p class="mb-0">Check the subcategories above.</p></div></div></div>
            @endforelse
        </div>
    </div>
</section>
@endsection

