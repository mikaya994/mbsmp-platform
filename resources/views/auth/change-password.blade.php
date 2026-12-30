@extends('layouts.app')
@section('title', 'Change Password')
@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-soft">
                <div class="card-body p-4">
                    @if (auth()->user()->must_change_password)
                        <div class="alert alert-warning"><i class="bi bi-shield-exclamation me-1"></i> You must set a new password before continuing.</div>
                    @endif
                    <h5 class="fw-bold mb-3">Update your password</h5>
                    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.account.password.update' : 'admin.password.update') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Current password</label>
                            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                            @error('current_password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">New password</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" minlength="8">
                            <div class="form-text">At least 8 characters with uppercase and lowercase letters and a number.</div>
                            @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm new password</label>
                            <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-key me-1"></i>Update password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
