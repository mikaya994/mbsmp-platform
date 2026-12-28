@extends('layouts.guest')
@section('title', 'Not found')
@section('content')
    <div class="text-center">
        <div class="display-5 fw-bold text-secondary mb-2">404</div>
        <h1 class="h5 fw-bold">Page not found</h1>
        <p class="text-secondary">The page or record you are looking for does not exist, or belongs to another business.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Go to platform home</a>
    </div>
@endsection
