@extends('layouts.app')
@section('title', $member->exists ? 'Edit Staff Member' : 'Add Staff Member')
@section('content')
<form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}">
    @csrf
    @if ($member->exists) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-person-badge me-1"></i>Staff details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Full name *</label><input name="name" value="{{ old('name', $member->name) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input name="phone" value="{{ old('phone', $member->phone) }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Email *</label><input type="email" name="email" value="{{ old('email', $member->email) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Username *</label><input name="username" value="{{ old('username', $member->username) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">{{ $member->exists ? 'New password (leave blank to keep)' : 'Password *' }}</label><input type="password" name="password" class="form-control" @if (! $member->exists) required @endif minlength="8" autocomplete="new-password"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Confirm password</label><input type="password" name="password_confirmation" class="form-control" @if (! $member->exists) required @endif autocomplete="new-password"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select"><option value="active" @selected(old('status', $member->status ?? 'active') === 'active')>Active</option><option value="inactive" @selected(old('status', $member->status) === 'inactive')>Inactive</option></select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="mcp" @checked(old('must_change_password'))><label class="form-check-label small" for="mcp">Require password change at next login</label></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-shield-lock me-1"></i>Roles</div>
                <div class="card-body">
                    @php $assigned = old('role_ids', $member->exists ? $member->roles->pluck('id')->all() : []); @endphp
                    @forelse ($roles as $role)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="role_ids[]" value="{{ $role->id }}" id="role_{{ $role->id }}" @checked(in_array($role->id, array_map('intval', (array) $assigned), true))>
                            <label class="form-check-label" for="role_{{ $role->id }}"><strong>{{ $role->name }}</strong><span class="d-block small text-secondary">{{ $role->description ?: $role->permissions->count() . ' permissions' }}</span></label>
                        </div>
                    @empty
                        <div class="alert alert-light border small">No roles yet. <a href="{{ route('admin.roles.create') }}">Create a role</a> to grant permissions.</div>
                    @endforelse
                    <div class="form-text mb-3">Staff can only access modules allowed by their role permissions. <a href="{{ route('admin.roles.index') }}">Manage roles</a>.</div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save staff account</button>
                        <a href="{{ route('admin.staff.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
