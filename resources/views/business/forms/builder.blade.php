@extends('layouts.app')
@section('title', 'Form Builder — ' . $form->title)
@push('styles')
<style>
    .min-w-0 { min-width: 0; }
    .fb-field.drop-target { border-top: 3px solid var(--mbsmp-primary); }
    .fb-section.drop-target { outline: 2px dashed var(--mbsmp-primary); }
    .fb-props .form-label { margin-bottom: .15rem; }
</style>
@endpush
@section('content')
<div id="fbApp"
     data-save-url="{{ route('admin.forms.schema.save', $form) }}"
     data-publish-url="{{ route('admin.forms.publish', $form) }}"
     data-unpublish-url="{{ route('admin.forms.unpublish', $form) }}"
     data-template-url="{{ route('admin.forms.templates.store', $form) }}"
     data-status="{{ $form->status }}">

    <div class="page-header">
        <div>
            <h1 class="d-flex align-items-center gap-2">{{ $form->title }} <span class="badge {{ $form->status === 'published' ? 'bg-success' : 'bg-secondary' }}" id="fbStatusBadge">{{ ucfirst($form->status) }}</span> <span class="badge bg-warning text-dark d-none" id="fbDirty">Unsaved changes</span></h1>
            <div class="lead-sm">
                @if ($form->status === 'published')
                    Public link: <a href="{{ route('site.form.show', [auth()->user()->business->slug, $form->slug]) }}" target="_blank" class="copy-field">{{ url('/' . auth()->user()->business->slug . '/request/' . $form->slug) }}</a>
                    <button type="button" class="btn btn-link btn-sm p-0" data-copy="{{ url('/' . auth()->user()->business->slug . '/request/' . $form->slug) }}">copy</button>
                @else
                    Draft — publish to make the public link live.
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.forms.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Forms</a>
            <button type="button" class="btn btn-outline-secondary" id="fbPreviewBtn"><i class="bi bi-eye me-1"></i>Preview</button>
            <a href="{{ route('admin.forms.preview', $form) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-window me-1"></i>Server preview</a>
            <button type="button" class="btn btn-outline-secondary" id="fbSaveTemplateBtn" title="Saves the last saved version as a template"><i class="bi bi-bookmark-plus me-1"></i>Save as template</button>
            <button type="button" class="btn btn-outline-primary" id="fbTogglePublish"><i class="bi bi-send me-1"></i>Publish</button>
            <button type="button" class="btn btn-primary" id="fbSave"><i class="bi bi-check2 me-1"></i>Save form</button>
        </div>
    </div>

    <div id="fbToast" class="mb-2"></div>

    <div class="fb-shell">
        <div class="fb-panel fb-palette">
            <div class="px-3 py-2 border-bottom fw-semibold small"><i class="bi bi-plus-square me-1"></i>Field types</div>
            <div class="palette-grid">
                @foreach ($types as $typeKey => $meta)
                    <button type="button" class="palette-btn" data-add-type="{{ $typeKey }}" title="Add {{ $meta['label'] }}">
                        <i class="bi {{ $meta['icon'] }}"></i><span>{{ $meta['label'] }}</span>
                    </button>
                @endforeach
            </div>
            <div class="px-3 pb-3 small text-secondary">
                Click a field type to add it, or drag fields on the canvas to reorder. Drag section headers to reorder sections.
            </div>
        </div>

        <div class="fb-panel fb-canvas" id="fbCanvas"></div>

        <div class="fb-panel fb-props">
            <div class="px-3 py-2 border-bottom fw-semibold small"><i class="bi bi-sliders me-1"></i>Properties</div>
            <div id="fbProps"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="fbPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Live Preview — <span id="fbPreviewTitle"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body fb-preview" id="fbPreviewBody"></div>
    </div></div>
</div>

<script type="application/json" id="fbSchema">@json($schema)</script>
<script type="application/json" id="fbTypes">@json($types)</script>
@endsection
@push('scripts')
<script src="{{ asset('js/form-builder.js') }}"></script>
@endpush
