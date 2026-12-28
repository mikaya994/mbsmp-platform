@extends('layouts.app')
@section('title', __('app.account.title'))
@section('content')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-person me-1"></i>{{ __('app.account.profile') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.account.update' : 'admin.account.update') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.full_name') }}</label>
                            <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.email') }}</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.phone') }}</label>
                            <input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="locale">{{ __('app.account.language') }}</label>
                            <select name="locale" id="locale" class="form-select">
                                @foreach (\App\Support\Locale::SUPPORTED as $code => $label)
                                    <option value="{{ $code }}" @selected(old('locale', \App\Support\Locale::normalize($user->locale) ?: \App\Support\Locale::current()) === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('app.account.language_hint') }}</div>
                        </div>
                        <div class="mb-3 small text-secondary">
                            {{ __('app.account.username') }}: <strong>{{ $user->username ?: '—' }}</strong> · {{ __('app.account.role') }}: <strong>{{ __('app.roles.' . $user->role) }}</strong>
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ __('app.account.save_profile') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-key me-1"></i>{{ __('app.account.change_password') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.account.password' : 'admin.account.password') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.current_password') }}</label>
                            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                            @error('current_password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.new_password') }}</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password">
                            @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">{{ __('app.account.confirm_password') }}</label>
                            <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                        <button class="btn btn-outline-primary"><i class="bi bi-shield-lock me-1"></i>{{ __('app.account.change_password') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
