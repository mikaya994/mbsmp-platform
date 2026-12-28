@php
    $b = $branding;
    $theme = $schema['appearance']['theme_color'] ?? '#2563eb';
    $fontMap = ['system' => 'system-ui, -apple-system, "Segoe UI", Arial, sans-serif', 'inter' => 'Inter, "Segoe UI", system-ui, Arial, sans-serif', 'serif' => 'Georgia, serif', 'mono' => 'ui-monospace, Menlo, Consolas, monospace', 'rounded' => 'ui-rounded, "Segoe UI", system-ui, sans-serif'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview — {{ $form->title }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root { --pub-primary: {{ $b['primary_color'] ?: '#2563eb' }}; --pub-secondary: {{ $b['secondary_color'] ?: '#0f172a' }}; --pub-bg: {{ $b['background_color'] ?: '#f8fafc' }}; --pub-font: {{ $fontMap[$b['font_family'] ?? 'system'] ?? $fontMap['system'] }}; }
    </style>
</head>
<body class="pub-body">
<div class="pub-preview-banner"><i class="bi bi-eye me-1"></i><strong>Form preview</strong> — submissions are disabled. This is the exact public form appearance. <a href="{{ route('admin.forms.builder', $form) }}" class="ms-2 fw-semibold">Back to builder</a></div>
<nav class="pub-navbar py-2 mb-4"><div class="container d-flex align-items-center gap-2 fw-bold" style="color: var(--pub-secondary)">
    @if (! empty($b['logo']))<img src="{{ asset($b['logo']) }}" alt="" style="max-height:34px">@else<span class="brand-initial" style="width:34px;height:34px;border-radius:9px;display:grid;place-items:center;color:#fff;background:var(--pub-primary);font-size:.95rem">{{ strtoupper(mb_substr($business->name, 0, 1)) }}</span>@endif
    {{ $business->name }}
</div></nav>
<div class="container pb-5" style="max-width: 820px;">
    <div class="card pub-form-card">
        <div class="card-body p-4 p-md-5">
            <h2 class="fw-bold mb-1">{{ $schema['title'] }}</h2>
            @if (! empty($schema['description']))<p class="text-secondary">{{ $schema['description'] }}</p>@endif
            <form onsubmit="return false" id="dynamicForm">
                <h6 class="fw-bold text-uppercase small text-secondary border-bottom pb-2 mb-3">Your Details</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6"><label class="form-label fw-semibold">Your Name <span class="required-star">*</span></label><input class="form-control" placeholder="Full name"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Phone Number <span class="required-star">*</span></label><input class="form-control" placeholder="+255 ..."></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Email Address</label><input class="form-control" placeholder="you@email.com"></div>
                </div>
                @include('public.partials.form-fields', ['schema' => $schema])
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-light d-none" id="prevStep">Previous</button>
                    <button type="button" class="btn pub-btn-primary btn-lg flex-grow-1" id="nextStep">Next</button>
                    <button type="button" class="btn pub-btn-primary btn-lg flex-grow-1" id="submitBtn" style="background: {{ $theme }}; border-color: {{ $theme }}">{{ $schema['submit_label'] ?? 'Submit Request' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/form-render.js') }}"></script>
</body>
</html>
