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
                <button type="button" class="btn btn-outline-secondary" id="togglePassword" aria-label="Show password" title="Show password" tabindex="-1"><i class="bi bi-eye" id="togglePasswordIcon"></i></button>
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
    <div class="text-center small mt-2">
        <a href="{{ route('download.android') }}" class="text-decoration-none"><i class="bi bi-android2 me-1"></i>Download Android app (APK)</a>
    </div>
    <script>
        (function () {
            var btn = document.getElementById('togglePassword');
            var input = document.getElementById('password');
            if (!btn || !input) { return; }
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                var icon = document.getElementById('togglePasswordIcon');
                if (icon) { icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye'; }
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.title = show ? 'Hide password' : 'Show password';
                input.focus();
            });
        })();
    </script>
@endsection
