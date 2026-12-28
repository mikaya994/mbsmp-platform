@extends('layouts.public')
@section('title', 'Service Categories')
@section('content')
@php $biz = $site['business']; @endphp
<section class="pub-hero py-5"><div class="container position-relative"><h1 class="fw-bold mb-1">Service Categories</h1><p class="lead mb-0">Select a category to explore its services.</p></div></section>
<section class="pub-section">
    <div class="container">
        @if ($site['categories']->isEmpty())
            <div class="card shadow-soft"><div class="empty-state"><i class="bi bi-diagram-3"></i><h5>No categories published yet</h5></div></div>
        @else
            <div class="row g-4">
                @foreach ($site['categories'] as $cat)
                    <div class="col-md-6 col-lg-4">
                        <a class="pub-cat-card p-4 h-100" href="{{ $site['isPreview'] ? '#' : route('site.category', [$biz->slug, $cat->slug]) }}">
                            <span class="cat-icon"><i class="bi {{ $cat->icon ?: 'bi-folder2-open' }}"></i></span>
                            <span>
                                <span class="fw-bold d-block fs-5">{{ $cat->localized('name') }}</span>
                                @if ($cat->localized('description'))<span class="small text-secondary d-block">{{ \Illuminate\Support\Str::limit($cat->localized('description'), 80) }}</span>@endif
                                <span class="small text-secondary">{{ $cat->children->count() }} subcategor{{ $cat->children->count() === 1 ? 'y' : 'ies' }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

