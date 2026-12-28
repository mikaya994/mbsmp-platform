@extends('layouts.app')
@section('title', $role->exists ? 'Edit Role' : 'New Role')
@section('content')
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
    @csrf
    @if ($role->exists) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-shield-lock me-1"></i>Permissions</div>
                <div class="card-body">
                    <div class="row g-4">
                        @foreach ($groups as $group => $permissions)
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="fw-bold small text-uppercase text-secondary mb-2">{{ $group }}</div>
                                    @foreach ($permissions as $slug => $label)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $slug }}" id="p_{{ str_replace('.', '_', $slug) }}" @checked(in_array($slug, old('permissions', $selected), true))>
                                            <label class="form-check-label small" for="p_{{ str_replace('.', '_', $slug) }}">{{ $label }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-pencil me-1"></i>Role details</div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Role name *</label><input name="name" value="{{ old('name', $role->name) }}" class="form-control" required maxlength="100"></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Description</label><textarea name="description" class="form-control" rows="3">{{ old('description', $role->description) }}</textarea></div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save role</button>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
