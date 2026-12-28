@extends('layouts.app')
@section('title', 'Support')
@section('content')
<div class="page-header">
    <div><h1>Support Tickets</h1><div class="lead-sm">Need help from the platform team? Send a ticket and track replies here.</div></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTicketModal"><i class="bi bi-plus-lg me-1"></i>New Ticket</button>
</div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Subject</th><th>Priority</th><th>Status</th><th>Created</th><th></th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="small">#{{ $ticket->id }}</td>
                    <td class="fw-semibold">{{ $ticket->subject }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($ticket->priority) }}</span></td>
                    <td><span class="badge bg-{{ $ticket->status === 'open' ? 'warning text-dark' : ($ticket->status === 'resolved' ? 'success' : ($ticket->status === 'closed' ? 'secondary' : 'info text-dark')) }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span></td>
                    <td class="small">{{ $ticket->created_at->format('M d, Y H:i') }}</td>
                    <td class="table-actions"><a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-life-preserver"></i><h5>No support tickets</h5><p class="mb-0">Create a ticket if you need help from the platform team.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>

<div class="modal fade" id="newTicketModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('admin.tickets.store') }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">New Support Ticket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label fw-semibold">Subject *</label><input name="subject" class="form-control" required maxlength="190"></div>
                <div class="mb-2"><label class="form-label fw-semibold">Priority</label><select name="priority" class="form-select"><option value="normal">Normal</option><option value="high">High</option><option value="low">Low</option></select></div>
                <div class="mb-0"><label class="form-label fw-semibold">Message *</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Submit ticket</button></div>
        </form>
    </div></div>
</div>
@endsection
