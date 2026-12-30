@extends('layouts.demo')
@section('title', 'Demo Email Inbox')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1"><i class="bi bi-envelope-open me-1"></i>Demo Email Inbox</h1>
        <div class="small text-secondary">Account security emails (OTP codes, password changes, status changes) sent by the platform. In production these go to real inboxes via SMTP.</div>
    </div>
    <a href="{{ route('demo.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Demo home</a>
</div>
@forelse ($emails as $mail)
    <div class="card shadow-soft mb-2">
        <div class="card-header d-flex justify-content-between flex-wrap gap-2 small">
            <span><strong>{{ $mail->subject }}</strong> — to {{ $mail->to_email }}</span>
            <span>
                <span class="badge bg-{{ $mail->status === 'failed' ? 'danger' : 'secondary' }}">{{ ucfirst($mail->status) }}</span>
                <span class="text-secondary ms-2">{{ $mail->created_at ? $mail->created_at->format('M d, Y H:i:s') : '' }}</span>
            </span>
        </div>
        <div class="card-body small"><pre class="mb-0" style="white-space:pre-wrap;font-family:inherit">{{ $mail->body }}</pre></div>
    </div>
@empty
    <div class="card shadow-soft"><div class="card-body text-secondary">No emails sent yet. Request a password reset code to see the OTP email here.</div></div>
@endforelse
@endsection
