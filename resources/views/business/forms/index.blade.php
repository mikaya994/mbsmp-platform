@extends('layouts.app')
@section('title', 'Dynamic Form Builder')
@section('content')
<div class="page-header">
    <div><h1>Forms</h1><div class="lead-sm">Build dynamic customer request forms with sections, conditional logic and file uploads.</div></div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.forms.templates.index') }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-richtext me-1"></i>Templates</a>
        <a href="{{ route('admin.forms.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Form</a>
    </div>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:200px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Form title"></div>
        <div><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select"><option value="">All statuses</option><option value="published" @selected(request('status') === 'published')>Published</option><option value="draft" @selected(request('status') === 'draft')>Draft</option></select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.forms.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Form</th><th>Category / Service</th><th>Status</th><th>Fields</th><th>Submissions</th><th>Availability</th><th class="table-actions">Actions</th></tr></thead>
            <tbody>
            @forelse ($forms as $form)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $form->title }}</div>
                        <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($form->description, 60) }}</div>
                        @if ($form->status === 'published')
                            <div class="small mt-1"><a href="{{ route('site.form.show', [auth()->user()->business->slug, $form->slug]) }}" target="_blank" class="copy-field text-decoration-none"><i class="bi bi-link-45deg"></i> /{{ auth()->user()->business->slug }}/request/{{ $form->slug }}</a></div>
                        @endif
                    </td>
                    <td class="small">{{ $form->category->name ?? '—' }}@if ($form->service)<br><span class="text-secondary">{{ $form->service->name }}</span>@endif</td>
                    <td><span class="badge bg-{{ $form->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($form->status) }}</span></td>
                    <td>{{ $form->fields_count }}</td>
                    <td>{{ $form->submissions_count }}</td>
                    <td class="small">
                        @if ($form->available_from)<span class="d-block">From {{ $form->available_from->format('M d, Y') }}</span>@endif
                        @if ($form->expires_at)<span class="d-block">Until {{ $form->expires_at->format('M d, Y') }}</span>@endif
                        @if (! $form->available_from && ! $form->expires_at)<span class="text-secondary">Always</span>@endif
                    </td>
                    <td class="table-actions">
                        <a href="{{ route('admin.forms.builder', $form) }}" class="btn btn-sm btn-primary" title="Open builder"><i class="bi bi-pencil-square"></i> Build</a>
                        <a href="{{ route('admin.forms.preview', $form) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Preview"><i class="bi bi-eye"></i></a>
                        <form method="POST" action="{{ route($form->status === 'published' ? 'admin.forms.unpublish' : 'admin.forms.publish', $form) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-{{ $form->status === 'published' ? 'warning' : 'success' }}" title="{{ $form->status === 'published' ? 'Unpublish' : 'Publish' }}"><i class="bi bi-send"></i></button></form>
                        <form method="POST" action="{{ route('admin.forms.duplicate', $form) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" title="Duplicate"><i class="bi bi-copy"></i></button></form>
                        <form method="POST" action="{{ route('admin.forms.destroy', $form) }}" class="d-inline" data-confirm="Delete form '{{ $form->title }}'? Existing submissions are preserved.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-ui-checks-grid"></i><h5>No forms yet</h5><p class="mb-0">Create your first dynamic request form or start from a template.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $forms->links() }}</div>
@endsection
