@extends('layouts.app')
@section('title', 'Edit ' . $business->name)
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-pencil me-1"></i>Business profile</div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.businesses.update', $business) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label fw-semibold">Business name *</label><input name="name" value="{{ old('name', $business->name) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Phone</label><input name="phone" value="{{ old('phone', $business->phone) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Email *</label><input type="email" name="email" value="{{ old('email', $business->email) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Address</label><input name="address" value="{{ old('address', $business->address) }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Internal notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', $business->notes) }}</textarea></div>
                    <div class="col-12"><div class="alert alert-light border small mb-0">Public slug: <strong>{{ $business->slug }}</strong> (kept stable so public links never break).</div></div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save changes</button>
                    <a href="{{ route('superadmin.businesses.show', $business) }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
@endsection
