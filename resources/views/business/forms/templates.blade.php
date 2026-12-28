@extends('layouts.app')
@section('title', 'Form Templates')
@section('content')
<div class="page-header">
    <div><h1>Form Templates</h1><div class="lead-sm">Reusable form blueprints. Create a form from a template, then customize it freely.</div></div>
    <a href="{{ route('admin.forms.index') }}" class="btn btn-light">Back to forms</a>
</div>
<div class="row g-4">
    @forelse ($templates as $template)
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="fw-bold mb-0">{{ $template->name }}</h5>
                        <span class="badge bg-{{ $template->is_global ? 'info text-dark' : 'secondary' }}">{{ $template->is_global ? 'Platform template' : 'My template' }}</span>
                    </div>
                    <p class="text-secondary small">{{ $template->description ?: 'No description.' }}</p>
                    @php $fieldTotal = collect($template->schema['sections'] ?? [])->sum(fn ($s) => count($s['fields'] ?? [])); @endphp
                    <div class="small text-secondary mb-3">{{ count($template->schema['sections'] ?? []) }} section(s) · {{ $fieldTotal }} field(s)</div>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <form method="POST" action="{{ route('admin.forms.templates.use', $template) }}" class="d-flex gap-2 flex-grow-1">
                            @csrf
                            <input name="title" class="form-control form-control-sm" placeholder="New form title (optional)" value="{{ $template->name }}">
                            <button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i>Use template</button>
                        </form>
                        @if (! $template->is_global)
                            <form method="POST" action="{{ route('admin.forms.templates.destroy', $template) }}" data-confirm="Delete template '{{ $template->name }}'?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card shadow-soft"><div class="empty-state"><i class="bi bi-file-earmark-richtext"></i><h5>No templates available</h5></div></div></div>
    @endforelse
</div>
@endsection
