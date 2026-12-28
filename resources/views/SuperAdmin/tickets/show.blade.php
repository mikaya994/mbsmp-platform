@extends('layouts.app')
@section('title', 'Ticket #' . $ticket->id)
@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
    <div class="card shadow-soft mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-life-preserver me-1"></i>{{ $ticket->subject }}</span>
            <span class="badge bg-{{ $ticket->status === 'open' ? 'warning text-dark' : ($ticket->status === 'resolved' ? 'success' : 'secondary') }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span>
        </div>
        <div class="card-body">
            <div class="small text-secondary mb-2">From {{ $ticket->user->name ?? '—' }} ({{ $ticket->user->email ?? '—' }}) · {{ $ticket->business->name ?? 'Platform' }} · {{ $ticket->created_at->format('M d, Y H:i') }} · Priority: {{ ucfirst($ticket->priority) }}</div>
            <div class="border rounded p-3 bg-body-tertiary" style="white-space: pre-line">{{ $ticket->message }}</div>
            @if ($ticket->response)
                <hr>
                <div class="fw-semibold mb-1"><i class="bi bi-reply me-1"></i>Previous response <span class="small text-secondary fw-normal">by {{ $ticket->responder->name ?? '—' }} · {{ $ticket->responded_at?->format('M d, Y H:i') }}</span></div>
                <div class="border rounded p-3" style="white-space: pre-line">{{ $ticket->response }}</div>
            @endif
        </div>
    </div>
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-reply me-1"></i>Respond</div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.tickets.respond', $ticket) }}">
                @csrf
                <div class="mb-3"><label class="form-label fw-semibold">Response</label><textarea name="response" class="form-control" rows="5" required>{{ old('response', $ticket->response) }}</textarea></div>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4"><label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            @foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $v)
                                <option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8"><button class="btn btn-primary"><i class="bi bi-send me-1"></i>Send response</button> <a href="{{ route('superadmin.tickets.index') }}" class="btn btn-light">Back</a></div>
                </div>
            </form>
        </div>
    </div>
</div></div>
@endsection
