@extends('layouts.app')
@section('title', 'Businesses')
@section('content')
<div class="page-header">
    <div><h1>Registered Businesses</h1><div class="lead-sm">Activate, suspend and manage every business on the platform.</div></div>
    <a href="{{ route('superadmin.businesses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Register Business</a>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:220px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, slug, email, phone"></div>
        <div><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (['active' => 'Active', 'expired' => 'Expired', 'suspended' => 'Suspended'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('superadmin.businesses.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Business</th><th>Contact</th><th>Status</th><th>Subscription</th><th>Users</th><th>Requests</th><th>Jobs</th><th></th></tr></thead>
            <tbody>
            @forelse ($businesses as $biz)
                <tr>
                    <td><div class="fw-semibold">{{ $biz->name }}</div><div class="small text-secondary">/{{ $biz->slug }}</div></td>
                    <td class="small">{{ $biz->email }}<br><span class="text-secondary">{{ $biz->phone }}</span></td>
                    <td><span class="badge bg-{{ $biz->status === 'active' ? 'success' : ($biz->status === 'suspended' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($biz->status) }}</span></td>
                    <td class="small">{{ $biz->subscription_starts_at ? $biz->subscription_starts_at->format('M d, Y') : '—' }}<br><span class="text-secondary">to {{ $biz->subscription_expires_at ? $biz->subscription_expires_at->format('M d, Y') : '—' }}</span></td>
                    <td>{{ $biz->users_count }}</td>
                    <td>{{ $biz->submissions_count }}</td>
                    <td>{{ $biz->jobs_count }}</td>
                    <td class="table-actions"><a href="{{ route('superadmin.businesses.show', $biz) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-gear me-1"></i>Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-buildings"></i><h5>No businesses found</h5><p class="mb-0">Register the first business to get started.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $businesses->links() }}</div>
@endsection
