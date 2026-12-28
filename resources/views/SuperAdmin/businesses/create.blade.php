@extends('layouts.app')
@section('title', 'Register Business')
@section('content')
<form method="POST" action="{{ route('superadmin.businesses.store') }}">
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-building me-1"></i>Business information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label fw-semibold">Business name *</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Phone</label><input name="phone" value="{{ old('phone') }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Business email *</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Address</label><input name="address" value="{{ old('address') }}" class="form-control"></div>
                        <div class="col-12"><label class="form-label fw-semibold">Short description</label><textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea></div>
                    </div>
                </div>
            </div>
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-person-badge me-1"></i>Business Admin account</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Admin full name *</label><input name="admin_name" value="{{ old('admin_name') }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Admin email *</label><input type="email" name="admin_email" value="{{ old('admin_email') }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Admin username *</label><input name="admin_username" value="{{ old('admin_username') }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Admin phone</label><input name="admin_phone" value="{{ old('admin_phone') }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Initial password *</label><input type="password" name="admin_password" class="form-control" required minlength="8"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Confirm password *</label><input type="password" name="admin_password_confirmation" class="form-control" required></div>
                        <div class="col-12">
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="mcp" @checked(old('must_change_password'))><label class="form-check-label" for="mcp">Require admin to change password on first login</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="starter_roles" value="1" id="sr" checked><label class="form-check-label" for="sr">Create starter staff roles (Staff, Senior Staff)</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="notify_admin" value="1" id="na" checked><label class="form-check-label" for="na">Notify admin by email (logged locally) and internal notification</label></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-calendar-range me-1"></i>Subscription</div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Start date *</label><input type="date" name="subscription_starts_at" value="{{ old('subscription_starts_at', now()->toDateString()) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Expiry date *</label><input type="date" name="subscription_expires_at" value="{{ old('subscription_expires_at', now()->addYear()->toDateString()) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Initial account status *</label>
                        <select name="status" class="form-select">
                            <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="suspended" @selected(old('status') === 'suspended')>Suspended</option>
                        </select>
                    </div>
                    <div class="mb-0"><label class="form-label fw-semibold">Internal notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea></div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-lg flex-grow-1"><i class="bi bi-check2-circle me-1"></i>Register business</button>
                <a href="{{ route('superadmin.businesses.index') }}" class="btn btn-light btn-lg">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
