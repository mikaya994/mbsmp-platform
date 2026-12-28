@extends('layouts.app')
@section('title', 'Activity Logs')
@section('content')
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:220px"><label class="form-label small fw-semibold">Search description</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="e.g. status, created, confirmed"></div>
        <div><label class="form-label small fw-semibold">Action</label><select name="action" class="form-select"><option value="">All actions</option>@foreach ($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.logs.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at ? $log->created_at->format('M d, Y H:i:s') : '—' }}</td>
                    <td class="small">{{ $log->user->name ?? 'System' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $log->action }}</span></td>
                    <td class="small">{{ $log->description }}</td>
                    <td class="small text-secondary">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-clock-history"></i><h5>No activity yet</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
