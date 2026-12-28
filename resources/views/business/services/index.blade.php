@extends('layouts.app')
@section('title', 'Services')
@section('content')
<div class="page-header">
    <div><h1>Services</h1><div class="lead-sm">Services shown on your public website and linked to request forms.</div></div>
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Service</a>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:200px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Service name"></div>
        <div><label class="form-label small fw-semibold">Category</label>
            <select name="category_id" class="form-select"><option value="">All categories</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>@endforeach</select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.services.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Service</th><th>Category</th><th>Price</th><th>Request form</th><th>Status</th><th>Featured</th><th class="table-actions">Actions</th></tr></thead>
            <tbody>
            @forelse ($services as $service)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($service->image)<img src="{{ asset($service->image) }}" alt="" class="rounded" style="width:40px;height:40px;object-fit:cover">@else<div class="stat-icon icon-blue" style="width:40px;height:40px;font-size:1rem"><i class="bi {{ $service->icon ?: 'bi-tools' }}"></i></div>@endif
                            <div><div class="fw-semibold">{{ $service->name }}</div><div class="small text-secondary">{{ \Illuminate\Support\Str::limit($service->description, 60) }}</div></div>
                        </div>
                    </td>
                    <td class="small">{{ $service->category->name ?? '—' }}</td>
                    <td class="small">{{ $service->price !== null ? (auth()->user()->business->settings->currency . ' ' . number_format((float) $service->price, 2)) : 'On request' }}</td>
                    <td class="small">@if ($service->form)<span class="badge bg-light text-dark border">{{ $service->form->title }}</span> <span class="badge bg-{{ $service->form->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($service->form->status) }}</span>@else <span class="text-secondary">None</span>@endif</td>
                    <td><span class="badge bg-{{ $service->is_active ? 'success' : 'secondary' }}">{{ $service->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td>@if ($service->is_featured)<span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Featured</span>@else<span class="text-secondary small">—</span>@endif</td>
                    <td class="table-actions">
                        <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="d-inline" data-confirm="Delete service '{{ $service->name }}'?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-tools"></i><h5>No services yet</h5><p class="mb-0">Add services under your categories and link them to request forms.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $services->links() }}</div>
@endsection
