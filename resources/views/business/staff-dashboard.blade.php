@extends('layouts.app')
@section('title', 'My Workspace')
@section('subtitle', $business->name . ' — staff dashboard')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon icon-blue"><i class="bi bi-kanban"></i></div><div><div class="stat-value">{{ $stats['assigned'] }}</div><div class="stat-label">Assigned jobs</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon icon-teal"><i class="bi bi-hourglass"></i></div><div><div class="stat-value">{{ $stats['active'] }}</div><div class="stat-label">In progress</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon icon-green"><i class="bi bi-check2-circle"></i></div><div><div class="stat-value">{{ $stats['completed'] }}</div><div class="stat-label">Completed</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center"><div class="stat-icon icon-red"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value">{{ $stats['urgent'] }}</div><div class="stat-label">High priority open</div></div></div></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft">
            <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-list-task me-1"></i>My assigned jobs</span><a href="{{ route('admin.jobs.index') }}" class="btn btn-sm btn-outline-primary">All jobs</a></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference</th><th>Job</th><th>Priority</th><th>Status</th><th>Due</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($recentJobs as $job)
                        <tr>
                            <td class="fw-semibold small">{{ $job->submission->reference_no }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($job->title, 45) }}</td>
                            <td><span class="badge bg-{{ in_array($job->priority, ['high', 'urgent'], true) ? 'danger' : 'light text-dark border' }}">{{ ucfirst($job->priority) }}</span></td>
                            <td><span class="badge bg-secondary">{{ $job->statusLabel() }}</span></td>
                            <td class="small">{{ $job->due_date ? $job->due_date->format('M d, Y') : '—' }}</td>
                            <td class="table-actions"><a href="{{ route('admin.jobs.show', $job) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-inbox"></i><h5>No jobs assigned yet</h5></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-bell me-1"></i>Latest notifications</div>
            <div class="list-group list-group-flush">
                @forelse ($notifications as $n)
                    <div class="list-group-item {{ $n->read_at ? '' : 'bg-primary bg-opacity-10' }}">
                        <div class="fw-semibold small">{{ $n->title }}</div>
                        <div class="small text-secondary">{{ $n->message }}</div>
                        <div class="small text-secondary">{{ $n->created_at?->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="list-group-item small text-secondary">No notifications.</div>
                @endforelse
            </div>
            <div class="card-footer bg-transparent"><a href="{{ route('admin.notifications.index') }}" class="small">View all notifications</a></div>
        </div>
    </div>
</div>
@endsection
