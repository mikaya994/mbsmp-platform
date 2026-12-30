@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
    <h1 class="h4 fw-bold mb-1">Forgot your password?</h1>
    <p class="text-secondary small mb-4">Enter your registered email address and we will send you a 6-digit verification code. The code expires after 5 minutes and can be used only once.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold" for="email">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-envelope me-1"></i>Send verification code</button>
    </form>
    <div class="text-center small mt-3">
        <a href="{{ route('login') }}">Back to sign in</a>
        @if (\App\Services\DemoService::enabled())
            · <a href="{{ route('demo.inbox') }}">Demo inbox (view sent codes)</a>
        @endif
    </div>
@endsection
