@extends('layouts.app')
@section('title', 'Platform Settings')
@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-gear me-1"></i>General platform settings</div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.settings.update') }}">
                @csrf @method('PUT')
                @php
                    $vals = [];
                    foreach ($settings as $group) { foreach ($group as $row) { $vals[$row->key] = $row->value; } }
                @endphp
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Platform name</label><input name="platform_name" value="{{ old('platform_name', $vals['platform_name'] ?? 'MBSMP') }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Default currency</label><input name="default_currency" value="{{ old('default_currency', $vals['default_currency'] ?? 'TSh') }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Support email</label><input type="email" name="support_email" value="{{ old('support_email', $vals['support_email'] ?? '') }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Tagline</label><input name="platform_tagline" value="{{ old('platform_tagline', $vals['platform_tagline'] ?? '') }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Platform notice / maintenance message</label><textarea name="maintenance_message" class="form-control" rows="3">{{ old('maintenance_message', $vals['maintenance_message'] ?? '') }}</textarea></div>
                </div>
                <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i>Save platform settings</button>
            </form>
        </div>
    </div>
</div></div>
@endsection
