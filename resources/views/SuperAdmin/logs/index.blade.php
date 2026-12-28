@extends('layouts.app')
@section('title', 'Platform Activity Logs')
@section('content')
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:220px"><label class="form-label small fw-semibold">Search description</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="e.g. suspended, request"></div>
        <div><label class="form-label small fw-semibold">Action</label>
            <select name="action" class="form-select"><option value="">All actions</option>@foreach ($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select>
        </div>
        <div><label class="form-label small fw-semibold">Business</label>
            <select name="business_id" class="form-select"><option value="">All businesses</option>@foreach ($businesses as $biz)<option value="{{ $biz->id }}" @selected((string) request('business_id') === (string) $biz->id)>{{ $biz->name }}</option>@endforeach</select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('superadmin.logs.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>When</th><th>User</th><th>Business</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at ? $log->created_at->format('M d, Y H:i:s') : '—' }}</td>
                    <td class="small">{{ $log->user->name ?? 'System' }}</td>
                    <td class="small">{{ $log->business->name ?? '—' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $log->action }}</span></td>
                    <td class="small">{{ $log->description }}</td>
                    <td class="small text-secondary">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-clock-history"></i><h5>No activity logs</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
