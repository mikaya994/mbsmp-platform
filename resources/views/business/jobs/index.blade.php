@extends('layouts.app')
@section('title', auth()->user()->isStaff() && ! auth()->user()->hasPermission('jobs.view_all') ? 'My Jobs' : 'Jobs')
@section('content')
<div class="page-header">
    <div><h1>{{ auth()->user()->isStaff() && ! auth()->user()->hasPermission('jobs.view_all') ? 'My Assigned Jobs' : 'Jobs' }}</h1><div class="lead-sm">Track processing, completion and delivery for every customer request.</div></div>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:200px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Reference, customer or job title"></div>
        <div><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select"><option value="">All statuses</option>@foreach (\App\Models\Job::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        </div>
        @if ($staff->isNotEmpty())
            <div><label class="form-label small fw-semibold">Assignee</label>
                <select name="assigned_to" class="form-select"><option value="">Everyone</option>@foreach ($staff as $member)<option value="{{ $member->id }}" @selected((string) request('assigned_to') === (string) $member->id)>{{ $member->name }}</option>@endforeach</select>
            </div>
        @endif
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.jobs.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Job</th><th>Customer</th><th>Assignee</th><th>Priority</th><th>Status</th><th>Payment</th><th>Due</th><th></th></tr></thead>
            <tbody>
            @forelse ($jobs as $job)
                <tr>
                    <td><div class="fw-semibold small">{{ $job->submission->reference_no }}</div><div class="small text-secondary">{{ \Illuminate\Support\Str::limit($job->title, 50) }}</div></td>
                    <td class="small">{{ $job->submission->customer_name }}<br><span class="text-secondary">{{ $job->submission->customer_phone }}</span></td>
                    <td class="small">{{ $job->assignee->name ?? 'Unassigned' }}</td>
                    <td><span class="badge bg-{{ $job->priority === 'urgent' ? 'danger' : ($job->priority === 'high' ? 'warning text-dark' : 'light text-dark border') }}">{{ ucfirst($job->priority) }}</span></td>
                    <td><span class="badge bg-secondary">{{ $job->statusLabel() }}</span></td>
                    <td><span class="badge bg-{{ $job->payment_status === 'paid' ? 'success' : ($job->payment_status === 'partially_paid' ? 'info text-dark' : 'warning text-dark') }}">{{ $job->paymentStatusLabel() }}</span></td>
                    <td class="small">{{ $job->due_date ? $job->due_date->format('M d, Y') : '—' }}</td>
                    <td class="table-actions"><a href="{{ route('admin.jobs.show', $job) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-kanban"></i><h5>No jobs found</h5><p class="mb-0">Jobs are created automatically from customer requests.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $jobs->links() }}</div>
@endsection
