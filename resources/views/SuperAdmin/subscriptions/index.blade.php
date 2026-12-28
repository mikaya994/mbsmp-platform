@extends('layouts.app')
@section('title', 'Subscription History')
@section('content')
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">Business</label>
            <select name="business_id" class="form-select">
                <option value="">All businesses</option>
                @foreach ($businesses as $biz)
                    <option value="{{ $biz->id }}" @selected((string) request('business_id') === (string) $biz->id)>{{ $biz->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">Action</label>
            <select name="action" class="form-select">
                <option value="">All actions</option>
                @foreach (['created', 'extended', 'activated', 'reactivated', 'suspended'] as $act)
                    <option value="{{ $act }}" @selected(request('action') === $act)>{{ ucfirst($act) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('superadmin.subscriptions.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date</th><th>Business</th><th>Action</th><th>Period</th><th>Previous expiry</th><th>Performed by</th><th>Note</th></tr></thead>
            <tbody>
            @forelse ($subscriptions as $sub)
                <tr>
                    <td class="small">{{ $sub->created_at ? $sub->created_at->format('M d, Y H:i') : '—' }}</td>
                    <td>@if ($sub->business)<a href="{{ route('superadmin.businesses.show', $sub->business) }}" class="fw-semibold text-decoration-none">{{ $sub->business->name }}</a>@else — @endif</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($sub->action) }}</span></td>
                    <td class="small">{{ $sub->starts_at->format('M d, Y') }} → {{ $sub->expires_at->format('M d, Y') }}</td>
                    <td class="small">{{ $sub->previous_expires_at ? $sub->previous_expires_at->format('M d, Y') : '—' }}</td>
                    <td class="small">{{ $sub->performer->name ?? 'System' }}</td>
                    <td class="small">{{ $sub->note ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-credit-card"></i><h5>No subscription history</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $subscriptions->links() }}</div>
@endsection
