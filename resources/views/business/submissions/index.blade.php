@extends('layouts.app')
@section('title', 'Customer Requests')
@section('content')
<div class="page-header">
    <div><h1>Customer Requests</h1><div class="lead-sm">Every form submission becomes a tracked request with a unique reference number.</div></div>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:200px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Reference, name, phone, email"></div>
        <div><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select"><option value="">All statuses</option>@foreach (\App\Models\FormSubmission::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        </div>
        <div><label class="form-label small fw-semibold">Form</label>
            <select name="form_id" class="form-select"><option value="">All forms</option>@foreach ($forms as $f)<option value="{{ $f->id }}" @selected((string) request('form_id') === (string) $f->id)>{{ $f->title }}</option>@endforeach</select>
        </div>
        <div><label class="form-label small fw-semibold">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.submissions.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Reference</th><th>Customer</th><th>Form</th><th>Status</th><th>Assigned to</th><th>Payment</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            @forelse ($submissions as $sub)
                <tr>
                    <td class="fw-semibold small">{{ $sub->reference_no }}</td>
                    <td class="small">{{ $sub->customer_name }}<br><span class="text-secondary">{{ $sub->customer_phone }}</span></td>
                    <td class="small">{{ $sub->form_title }}</td>
                    <td><span class="badge bg-{{ $sub->statusBadgeClass() }}">{{ $sub->statusLabel() }}</span></td>
                    <td class="small">{{ $sub->job && $sub->job->assignee ? $sub->job->assignee->name : '—' }}</td>
                    <td><span class="badge bg-{{ $sub->job && $sub->job->payment_status === 'paid' ? 'success' : ($sub->job && $sub->job->payment_status === 'partially_paid' ? 'info text-dark' : 'warning text-dark') }}">{{ $sub->job ? $sub->job->paymentStatusLabel() : '—' }}</span></td>
                    <td class="small text-nowrap">{{ $sub->created_at->format('M d, Y H:i') }}</td>
                    <td class="table-actions"><a href="{{ route('admin.submissions.show', $sub) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox"></i><h5>No customer requests found</h5><p class="mb-0">New submissions from your public website appear here.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $submissions->links() }}</div>
@endsection
