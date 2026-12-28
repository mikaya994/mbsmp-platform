@extends('layouts.guest')
@section('title', 'Session expired')
@section('content')
    <div class="text-center">
        <div class="display-5 fw-bold text-warning mb-2">419</div>
        <h1 class="h5 fw-bold">Session expired</h1>
        <p class="text-secondary">Your session has expired. Please go back and try again.</p>
        <a href="{{ route('login') }}" class="btn btn-primary">Sign in again</a>
    </div>
@endsection
