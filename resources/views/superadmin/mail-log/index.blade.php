@extends('layouts.app')
@section('title', 'Email Log')
@section('content')
<div class="page-header">
    <div>
        <h1>Email Log</h1>
        <div class="lead-sm">Security codes (password reset OTP) and account notifications sent by the platform. When real SMTP is configured these also arrive in the recipient's inbox.</div>
    </div>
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
