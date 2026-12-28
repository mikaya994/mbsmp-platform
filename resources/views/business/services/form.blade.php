@extends('layouts.app')
@section('title', $service->exists ? 'Edit Service' : 'Add Service')
@section('content')
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($service->exists) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-tools me-1"></i>Service details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label fw-semibold">Service name *</label><input name="name" value="{{ old('name', $service->name) }}" class="form-control" required maxlength="150"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Category *</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select category…</option>
                                @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('category_id', $service->category_id) === (string) $cat->id)>{{ $cat->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-8"><label class="form-label fw-semibold">Service name (Kiswahili)</label><input name="name_sw" value="{{ old('name_sw', $service->name_sw) }}" class="form-control" maxlength="150" placeholder="Jina la huduma kwa Kiswahili"></div>
                        <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" class="form-control" rows="4">{{ old('description', $service->description) }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">Description (Kiswahili)</label><textarea name="description_sw" class="form-control" rows="3" placeholder="Maelezo ya huduma kwa Kiswahili">{{ old('description_sw', $service->description_sw) }}</textarea></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Price ({{ auth()->user()->business->settings->currency }})</label><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $service->price) }}" class="form-control" placeholder="Leave empty for 'On request'"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Duration</label><input name="duration" value="{{ old('duration', $service->duration) }}" class="form-control" placeholder="e.g. 2 days"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Icon (Bootstrap Icons)</label><input name="icon" value="{{ old('icon', $service->icon) }}" class="form-control" placeholder="bi-printer"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Request form</label>
                            <select name="form_id" class="form-select">
                                <option value="">— No form linked —</option>
                                @foreach ($forms as $f)<option value="{{ $f->id }}" @selected((string) old('form_id', $service->form_id) === (string) $f->id)>{{ $f->title }} ({{ ucfirst($f->status) }})</option>@endforeach
                            </select>
                            <div class="form-text">Customers clicking "Request this service" will open this form.</div>
                        </div>
                        <div class="col-md-3"><label class="form-label fw-semibold">Sort order</label><input type="number" min="0" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label fw-semibold">Image</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
                        @if ($service->exists && $service->image)<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="ri"><label class="form-check-label" for="ri">Remove current image</label></div></div>@endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-toggles me-1"></i>Visibility</div>
                <div class="card-body">
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" @checked(old('is_active', $service->is_active ?? true))><label class="form-check-label" for="ia">Active (shown on website)</label></div>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="if" @checked(old('is_featured', $service->is_featured ?? false))><label class="form-check-label" for="if">Featured on homepage</label></div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save service</button>
                        <a href="{{ route('admin.services.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
