@extends('layouts.app')
@section('title', 'Support Tickets')
@section('content')
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:220px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Subject or message"></div>
        <div><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Subject</th><th>Business</th><th>From</th><th>Priority</th><th>Status</th><th>Created</th><th></th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="small">#{{ $ticket->id }}</td>
                    <td class="fw-semibold">{{ $ticket->subject }}</td>
                    <td class="small">{{ $ticket->business->name ?? '—' }}</td>
                    <td class="small">{{ $ticket->user->name ?? '—' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($ticket->priority) }}</span></td>
                    <td><span class="badge bg-{{ $ticket->status === 'open' ? 'warning text-dark' : ($ticket->status === 'resolved' ? 'success' : ($ticket->status === 'closed' ? 'secondary' : 'info text-dark')) }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span></td>
                    <td class="small">{{ $ticket->created_at->format('M d, Y H:i') }}</td>
                    <td class="table-actions"><a href="{{ route('superadmin.tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-life-preserver"></i><h5>No support tickets</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
