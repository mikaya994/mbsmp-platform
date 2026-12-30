@extends('layouts.guest')
@section('title', 'Verify your code')
@section('content')
    <h1 class="h4 fw-bold mb-1">Enter verification code</h1>
    <p class="text-secondary small mb-4">If an account exists for your email address, we sent a 6-digit code. It expires in 5 minutes and is valid for one use only.</p>
    <form method="POST" action="{{ route('password.verify') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold" for="email">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" for="otp">6-digit verification code</label>
            <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control form-control-lg text-center @error('otp') is-invalid @enderror" placeholder="••••••" required autocomplete="one-time-code" autofocus>
            @error('otp')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-shield-check me-1"></i>Verify code</button>
    </form>
    <form method="POST" action="{{ route('password.resend') }}" class="mt-3">
        @csrf
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        <button type="submit" class="btn btn-link btn-sm w-100 text-decoration-none">Resend a new code</button>
    </form>
    <div class="text-center small mt-2">
        <a href="{{ route('password.request') }}">Use a different email</a> ·
        <a href="{{ route('login') }}">Back to sign in</a>
        @if (\App\Services\DemoService::enabled())
            · <a href="{{ route('demo.inbox') }}">Demo inbox</a>
        @endif
    </div>
@endsection
