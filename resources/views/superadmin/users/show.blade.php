@extends('layouts.app')
@section('title', 'Account: ' . $user->name)
@section('content')
<div class="page-header">
    <div>
        <h1>{{ $user->name }} <span class="badge bg-{{ $user->status === 'active' ? 'success' : ($user->status === 'disabled' ? 'secondary' : 'danger') }} align-middle">{{ ucfirst($user->status) }}</span></h1>
        <div class="lead-sm">Username: <code>{{ $user->username ?: '—' }}</code> · {{ $user->email }}</div>
    </div>
    <a href="{{ route('superadmin.users.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back to users</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-person-badge me-1"></i>Account details</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-5">Full name</dt><dd class="col-7">{{ $user->name }}</dd>
                    <dt class="col-5">Username</dt><dd class="col-7"><code>{{ $user->username ?: '—' }}</code></dd>
                    <dt class="col-5">Email</dt><dd class="col-7">{{ $user->email }}</dd>
                    <dt class="col-5">Phone</dt><dd class="col-7">{{ $user->phone ?: '—' }}</dd>
                    <dt class="col-5">Role</dt><dd class="col-7">{{ __('app.roles.' . $user->role) }}</dd>
                    <dt class="col-5">Business</dt><dd class="col-7">{{ $user->business ? $user->business->name : 'Platform (Super Admin)' }}</dd>
                    <dt class="col-5">Assigned roles</dt><dd class="col-7">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</dd>
                    <dt class="col-5">Account created</dt><dd class="col-7">{{ $user->created_at ? $user->created_at->format('M d, Y H:i') : '—' }}</dd>
                    <dt class="col-5">Last login</dt><dd class="col-7">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</dd>
                    <dt class="col-5">Account status</dt><dd class="col-7">{{ ucfirst($user->status) }}</dd>
                    <dt class="col-5">Active mobile tokens</dt><dd class="col-7">{{ $apiTokens }}</dd>
                    <dt class="col-5">Password</dt><dd class="col-7"><span class="badge bg-dark">Hashed — never viewable</span></dd>
                    @if ($user->blocked_at || $user->suspended_at || $user->disabled_at)
                        <dt class="col-5">Status changed</dt>
                        <dd class="col-7">{{ ($user->blocked_at ?: $user->suspended_at ?: $user->disabled_at)->format('M d, Y H:i') }}</dd>
                        <dt class="col-5">Reason</dt>
                        <dd class="col-7">{{ $user->block_reason ?: ($user->suspend_reason ?: ($user->disable_reason ?: '—')) }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-shield-lock me-1"></i>Account actions</div>
            <div class="card-body d-grid gap-3">
                @if ($user->status === 'active')
                    <form method="POST" action="{{ route('superadmin.users.block', $user) }}">
                        @csrf
                        <label class="form-label small fw-semibold">Block or suspend this account (active sessions are signed out immediately)</label>
                        <div class="input-group mb-2">
                            <select name="mode" class="form-select" style="max-width:130px"><option value="blocked">Block</option><option value="suspended">Suspend</option></select>
                            <input name="reason" class="form-control" placeholder="Reason (required)" required maxlength="500">
                            <button class="btn btn-warning">Apply</button>
                        </div>
                    </form>
                @endif
                @if (in_array($user->status, ['blocked', 'suspended'], true))
                    <form method="POST" action="{{ route('superadmin.users.unblock', $user) }}">
                        @csrf
                        <input name="reason" class="form-control mb-2" placeholder="Note (optional)">
                        <button class="btn btn-success w-100"><i class="bi bi-unlock me-1"></i>Unblock &amp; restore access</button>
                    </form>
                @endif
                @if ($user->status !== 'disabled')
                    <form method="POST" action="{{ route('superadmin.users.disable', $user) }}" onsubmit="return confirm('Deactivate this account permanently? Historical records are preserved and the user is signed out everywhere.');">
                        @csrf
                        <label class="form-label small fw-semibold">Deactivate account (safe: records preserved, no hard delete)</label>
                        <input name="reason" class="form-control mb-2" placeholder="Reason (required)" required maxlength="500">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirmDisable" required>
                            <label class="form-check-label small" for="confirmDisable">I confirm I want to deactivate this account</label>
                        </div>
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-person-x me-1"></i>Deactivate account</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('superadmin.users.restore', $user) }}">
                        @csrf
                        <input name="reason" class="form-control mb-2" placeholder="Note (optional)">
                        <button class="btn btn-success w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore deactivated account</button>
                    </form>
                @endif
                @if ($user->status !== 'disabled')
                    <form method="POST" action="{{ route('superadmin.users.send-reset', $user) }}">
                        @csrf
                        <label class="form-label small fw-semibold">Initiate a secure password reset (emails a one-time link; never shows the password)</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="require_change" value="1" id="requireChange">
                            <label class="form-check-label small" for="requireChange">Also require a password change at next login</label>
                        </div>
                        <button class="btn btn-outline-primary w-100"><i class="bi bi-envelope-arrow-up me-1"></i>Send password reset link</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-journal-text me-1"></i>Account management &amp; suspension history</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Action</th><th>Status</th><th>Reason</th><th>Admin</th><th>When</th></tr></thead>
                    <tbody>
                    @forelse ($history as $entry)
                        <tr>
                            <td class="small">{{ ucfirst(str_replace('_', ' ', $entry->action)) }}</td>
                            <td class="small">{{ $entry->previous_status ?: '—' }} → {{ $entry->new_status ?: '—' }}</td>
                            <td class="small">{{ $entry->reason ?: '—' }}</td>
                            <td class="small">{{ $entry->actor ? $entry->actor->name : 'Self-service' }}</td>
                            <td class="small text-nowrap">{{ $entry->created_at ? $entry->created_at->format('M d, Y H:i') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="small text-secondary p-3">No management actions recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-envelope-check me-1"></i>Email notifications sent</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Event</th><th>Subject</th><th>To</th><th>Status</th><th>When</th></tr></thead>
                    <tbody>
                    @forelse ($emailLogs as $mail)
                        <tr>
                            <td class="small"><code>{{ $mail->event }}</code></td>
                            <td class="small">{{ $mail->subject }}</td>
                            <td class="small">{{ $mail->to_email }}</td>
                            <td><span class="badge bg-{{ $mail->status === 'failed' ? 'danger' : 'success' }}">{{ ucfirst($mail->status) }}</span></td>
                            <td class="small text-nowrap">{{ $mail->created_at ? $mail->created_at->format('M d, H:i') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="small text-secondary p-3">No emails sent yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i>Recent activity</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Action</th><th>Description</th><th>When</th></tr></thead>
                    <tbody>
                    @forelse ($activity as $log)
                        <tr>
                            <td class="small"><code>{{ $log->action }}</code></td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small text-nowrap">{{ $log->created_at ? $log->created_at->format('M d, H:i') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="small text-secondary p-3">No activity yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
