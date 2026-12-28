@extends('layouts.guest')
@section('title', 'Access denied')
@section('content')
    <div class="text-center">
        <div class="display-5 fw-bold text-danger mb-2">403</div>
        <h1 class="h5 fw-bold">Access denied</h1>
        <p class="text-secondary">{{ $exception->getMessage() ?: 'You do not have permission to access this page.' }}</p>
        <a href="{{ auth()->check() ? route(auth()->user()->isSuperAdmin() ? 'superadmin.dashboard' : 'admin.dashboard') : route('home') }}" class="btn btn-primary">Go to dashboard</a>
    </div>
@endsection
