@extends('layouts.guest')
@section('title', __('app.auth.sign_in'))
@section('content')
    <h1 class="h4 fw-bold mb-1">{{ __('app.auth.welcome_back') }}</h1>
    <p class="text-secondary small mb-4">{{ __('app.auth.lead') }}</p>
    <form method="POST" action="{{ route('login.submit') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold" for="login">{{ __('app.auth.login') }}</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" required autofocus autocomplete="username" placeholder="you@business.com">
            </div>
            @error('login')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label fw-semibold" for="password">{{ __('app.auth.password') }}</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">{{ __('app.auth.forgot') }}</a>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password" placeholder="••••••••">
            </div>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small" for="login_locale">{{ __('app.language.pref') }}</label>
            <select name="locale" id="login_locale" class="form-select form-select-sm">
                @foreach (\App\Support\Locale::SUPPORTED as $code => $label)
                    <option value="{{ $code }}" @selected(\App\Support\Locale::current() === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">{{ __('app.auth.remember') }}</label>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>{{ __('app.auth.sign_in') }}</button>
    </form>
    <div class="text-center small text-secondary mt-4">
        {{ __('app.auth.no_account') }} <a href="{{ route('home') }}">{{ __('app.auth.directory') }}</a> {{ __('app.auth.to_request') }}
    </div>
    @if (\App\Services\DemoService::enabled())
        <hr class="my-3">
        <div class="small">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong><i class="bi bi-cone-striped me-1"></i>DEMO MODE — quick test logins</strong>
                <a href="{{ route('demo.index') }}" class="text-decoration-none">Demo guide</a>
            </div>
            <div class="d-grid gap-2">
                @foreach (\App\Services\DemoService::accounts() as $acc)
                    <form method="POST" action="{{ route($acc['login_route'], ['role' => $acc['login_role']]) }}">
                        @csrf
                        <button class="btn btn-outline-secondary btn-sm w-100 text-start">
                            <strong>{{ $acc['role_label'] }}</strong> — <code>{{ $acc['username'] }}</code> / <code>{{ $acc['password'] }}</code>
                        </button>
                    </form>
                @endforeach
            </div>
            <div class="text-center mt-2"><a href="{{ route('demo.inbox') }}">Open demo email inbox (OTP codes)</a></div>
        </div>
    @endif
@endsection
