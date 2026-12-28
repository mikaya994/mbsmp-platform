@extends('layouts.guest')
@section('title', 'Server error')
@section('content')
    <div class="text-center">
        <div class="display-5 fw-bold text-danger mb-2">500</div>
        <h1 class="h5 fw-bold">Something went wrong</h1>
        <p class="text-secondary">An unexpected error occurred. Please try again or contact support.</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Go to platform home</a>
    </div>
@endsection
