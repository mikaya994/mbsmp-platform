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
            <div class="small text-secondary mb-2">{{ $ticket->created_at->format('M d, Y H:i') }} · Priority: {{ ucfirst($ticket->priority) }} · Opened by {{ $ticket->user->name ?? '—' }}</div>
            <div class="border rounded p-3 bg-body-tertiary" style="white-space: pre-line">{{ $ticket->message }}</div>
            @if ($ticket->response)
                <hr>
                <div class="fw-semibold mb-1"><i class="bi bi-reply me-1"></i>Support response <span class="small text-secondary fw-normal">{{ $ticket->responder->name ?? '' }} · {{ $ticket->responded_at?->format('M d, Y H:i') }}</span></div>
                <div class="border rounded p-3" style="white-space: pre-line">{{ $ticket->response }}</div>
            @else
                <div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-clock me-1"></i>Waiting for a response from the platform team.</div>
            @endif
        </div>
    </div>
    <a href="{{ route('admin.tickets.index') }}" class="btn btn-light">Back to tickets</a>
</div></div>
@endsection
