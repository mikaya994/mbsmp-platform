@extends('layouts.app')
@section('title', 'New Form')
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-plus-circle me-1"></i>Create a new form</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.forms.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label fw-semibold">Form title *</label><input name="title" value="{{ old('title') }}" class="form-control form-control-lg" required maxlength="190" placeholder="e.g. Passport Application Request"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Form title (Kiswahili)</label><input name="title_sw" value="{{ old('title_sw') }}" class="form-control" maxlength="190" placeholder="mf. Ombi la Pasipoti"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Description</label><textarea name="description" class="form-control" rows="2" placeholder="Shown at the top of the form">{{ old('description') }}</textarea></div>
                <div class="mb-3"><label class="form-label fw-semibold">Description (Kiswahili)</label><textarea name="description_sw" class="form-control" rows="2" placeholder="Maelezo kwa Kiswahili">{{ old('description_sw') }}</textarea></div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6"><label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select"><option value="">— None —</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Service</label>
                        <select name="service_id" class="form-select"><option value="">— None —</option>@foreach ($services as $svc)<option value="{{ $svc->id }}" @selected((string) old('service_id') === (string) $svc->id)>{{ $svc->name }}</option>@endforeach</select>
                    </div>
                </div>
                <div class="alert alert-light border small">After creating the form you will open the <strong>Form Builder</strong>, where you can add sections, fields, validation rules, conditional logic and publish the form.</div>
                <div class="d-flex gap-2"><button class="btn btn-primary btn-lg"><i class="bi bi-magic me-1"></i>Create & open builder</button><a href="{{ route('admin.forms.index') }}" class="btn btn-light btn-lg">Cancel</a></div>
            </form>
        </div>
    </div>
</div></div>
@endsection
