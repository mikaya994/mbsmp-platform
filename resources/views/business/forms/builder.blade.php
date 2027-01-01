@extends('layouts.app')
@section('title', 'Form Builder — ' . $form->title)
@section('content')
@php
    $fbBiz = auth()->user()->business;
    $fbPublicUrl = url('/' . $fbBiz->slug . '/request/' . $form->slug);
@endphp
<div id="fbApp" class="gf-app"
     data-save-url="{{ route('admin.forms.schema.save', $form) }}"
     data-publish-url="{{ route('admin.forms.publish', $form) }}"
     data-unpublish-url="{{ route('admin.forms.unpublish', $form) }}"
     data-template-url="{{ route('admin.forms.templates.store', $form) }}"
     data-status="{{ $form->status }}">

    <div class="gf-topbar">
        <div class="gf-topbar-main">
            <span class="gf-logo" title="Form Builder"><i class="bi bi-ui-checks-grid"></i></span>
            <div class="gf-titlewrap">
                <input type="text" id="fbFormName" class="gf-formname" value="{{ $form->title }}" maxlength="190" placeholder="Untitled form" autocomplete="off" aria-label="Form title">
                <span class="gf-saved" id="fbSavedState">All changes saved</span>
                <span class="badge rounded-pill {{ $form->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}" id="fbStatusBadge">{{ ucfirst($form->status) }}</span>
            </div>
            <div class="gf-top-actions">
                <a href="{{ route('admin.forms.index') }}" class="btn btn-sm btn-light" title="Back to forms"><i class="bi bi-arrow-left"></i><span class="d-none d-xl-inline ms-1">Forms</span></a>
                @if ($form->status === 'published')
                    <a href="{{ $fbPublicUrl }}" target="_blank" class="btn btn-sm btn-light" title="Open the public form"><i class="bi bi-box-arrow-up-right"></i><span class="d-none d-xl-inline ms-1">Open live form</span></a>
                @endif
                <a href="{{ route('admin.forms.preview', $form) }}" target="_blank" class="btn btn-sm btn-light" title="Full page preview (new tab)"><i class="bi bi-window"></i></a>
                <button type="button" class="btn btn-sm btn-light" id="fbPreviewBtn" title="Preview form"><i class="bi bi-eye"></i><span class="d-none d-lg-inline ms-1">Preview</span></button>
                <button type="button" class="btn btn-sm btn-light" id="fbSaveTemplateBtn" title="Save the last saved version as a template"><i class="bi bi-bookmark-plus"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="fbTogglePublish"></button>
                <button type="button" class="btn btn-sm btn-primary" id="fbSave"><i class="bi bi-check2 me-1"></i>Save form</button>
            </div>
        </div>
        <div class="gf-tabs" role="tablist">
            <button type="button" class="gf-tab active" data-tab="questions" role="tab">Questions</button>
            @if (auth()->user()->hasPermission('requests.view'))
                <a class="gf-tab" href="{{ route('admin.submissions.index', ['form_id' => $form->id]) }}" role="tab" title="View responses to this form">Responses</a>
            @endif
            <button type="button" class="gf-tab" data-tab="settings" role="tab">Settings</button>
        </div>
    </div>

    <div class="gf-stage">
        <div class="gf-page">
            <div id="fbCanvas"></div>
        </div>
        <div class="gf-toolbar" role="toolbar" aria-label="Form tools">
            <button type="button" class="gf-tool gf-tool-primary" id="fbAddQuestion" title="Add question"><i class="bi bi-plus-lg"></i></button>
            <span class="gf-tool-sep"></span>
            <button type="button" class="gf-tool" id="fbAddSection" title="Add section"><i class="bi bi-layout-text-window-reverse"></i></button>
            <button type="button" class="gf-tool" id="fbOpenSettings" title="Form settings"><i class="bi bi-gear"></i></button>
            <button type="button" class="gf-tool" id="fbPreviewBtn2" title="Preview"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    <aside class="gf-side" id="fbSide" aria-hidden="true">
        <div class="gf-side-head">
            <span class="small fw-semibold" id="fbSideTitle"><i class="bi bi-sliders me-1"></i>Field settings</span>
            <button type="button" class="btn-close" id="fbSideClose" aria-label="Close settings"></button>
        </div>
        <div class="gf-side-body" id="fbProps"></div>
    </aside>

    <div id="fbToast" class="gf-toastbox"></div>
    <div id="fbTypeMenu" class="gf-typemenu d-none" role="menu" aria-label="Question type"></div>
</div>

<div class="modal fade" id="fbPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content gf-preview-modal">
        <div class="modal-header"><h5 class="modal-title">Preview — <span id="fbPreviewTitle"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body fb-preview" id="fbPreviewBody"></div>
    </div></div>
</div>

<script type="application/json" id="fbSchema">@json($schema)</script>
<script type="application/json" id="fbTypes">@json($types)</script>
@endsection
@push('scripts')
<script src="{{ asset('js/form-builder.js') }}"></script>
@endpush
