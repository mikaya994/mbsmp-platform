@extends('layouts.app')
@section('title', $customer->name)
@section('content')
<div class="page-header">
    <div><h1>{{ $customer->name }}</h1><div class="lead-sm">{{ $customer->phone }} · {{ $customer->email ?: 'No email' }}</div></div>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-light">Back to customers</a>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-person me-1"></i>Customer details</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
                    @csrf @method('PUT')
                    <div class="mb-2"><label class="form-label small fw-semibold">Name</label><input name="name" value="{{ old('name', $customer->name) }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Phone</label><input name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}" class="form-control"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Address</label><input name="address" value="{{ old('address', $customer->address) }}" class="form-control"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Internal notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', $customer->notes) }}</textarea></div>
                    @if (auth()->user()->hasPermission('customers.manage'))<button class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i>Save customer</button>@endif
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-inbox me-1"></i>Request history</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference</th><th>Form</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($customer->submissions as $sub)
                        <tr>
                            <td class="fw-semibold small">{{ $sub->reference_no }}</td>
                            <td class="small">{{ $sub->form_title }}</td>
                            <td><span class="badge bg-{{ $sub->statusBadgeClass() }}">{{ $sub->statusLabel() }}</span></td>
                            <td class="small">{{ $sub->created_at->format('M d, Y H:i') }}</td>
                            <td class="table-actions">@if (auth()->user()->hasPermission('requests.view'))<a href="{{ route('admin.submissions.show', $sub) }}" class="btn btn-sm btn-outline-primary">Open</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary small">No requests yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
