@extends('layouts.app')
@section('title', $business->name)
@section('subtitle', 'Business details, subscription and admin accounts')
@section('content')
<div class="page-header">
    <div>
        <h1>{{ $business->name }}
            <span class="badge bg-{{ $business->status === 'active' ? 'success' : ($business->status === 'suspended' ? 'danger' : 'warning text-dark') }} align-middle">{{ ucfirst($business->status) }}</span>
        </h1>
        <div class="lead-sm">Public URL: <a href="{{ url('/' . $business->slug) }}" target="_blank">{{ url('/' . $business->slug) }}</a> · Registered {{ $business->created_at->format('M d, Y') }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('superadmin.businesses.edit', $business) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Edit profile</a>
        <a href="{{ route('superadmin.businesses.index') }}" class="btn btn-light">Back to list</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Requests</div><div class="stat-value">{{ $submissionsCount }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Jobs</div><div class="stat-value">{{ $jobsCount }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Staff accounts</div><div class="stat-value">{{ $staffCount }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Payments collected</div><div class="stat-value">{{ $business->settings->currency ?? '' }} {{ number_format($paymentsTotal, 2) }}</div></div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-credit-card-2-front me-1"></i>Subscription control</div>
            <div class="card-body">
                <div class="row g-2 mb-3 small">
                    <div class="col-6"><span class="text-secondary d-block">Start date</span><strong>{{ $business->subscription_starts_at ? $business->subscription_starts_at->format('M d, Y') : '—' }}</strong></div>
                    <div class="col-6"><span class="text-secondary d-block">Expiry date</span><strong>{{ $business->subscription_expires_at ? $business->subscription_expires_at->format('M d, Y') : '—' }}</strong>
                        @if ($business->daysUntilExpiry() !== null)
                            <span class="small d-block {{ $business->daysUntilExpiry() < 0 ? 'text-danger' : ($business->daysUntilExpiry() <= 7 ? 'text-warning' : 'text-success') }}">{{ $business->daysUntilExpiry() < 0 ? abs($business->daysUntilExpiry()) . ' day(s) overdue' : $business->daysUntilExpiry() . ' day(s) remaining' }}</span>
                        @endif
                    </div>
                </div>

                @if ($business->status !== 'active')
                    <form method="POST" action="{{ route('superadmin.businesses.activate', $business) }}" class="mb-3">
                        @csrf
                        <button class="btn btn-success w-100"><i class="bi bi-play-circle me-1"></i>Activate business</button>
                        <div class="form-text">Activating an expired business requires a valid future expiry date — extend below if needed.</div>
                    </form>
                @endif

                <form method="POST" action="{{ route('superadmin.businesses.extend', $business) }}" class="border rounded p-3 mb-3">
                    @csrf
                    <div class="fw-semibold mb-2"><i class="bi bi-calendar-plus me-1"></i>Extend / reactivate subscription</div>
                    <div class="row g-2">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Start date</label><input type="date" name="starts_at" value="{{ $business->subscription_starts_at ? $business->subscription_starts_at->toDateString() : now()->toDateString() }}" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">New expiry date *</label><input type="date" name="expires_at" value="{{ now()->addYear()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Action *</label>
                            <select name="action" class="form-select form-select-sm">
                                <option value="extended">Extend</option>
                                <option value="reactivated">Reactivate</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Note</label><input name="note" class="form-control form-control-sm" placeholder="e.g. Annual renewal paid"></div>
                    </div>
                    <button class="btn btn-primary btn-sm mt-3"><i class="bi bi-check2 me-1"></i>Apply subscription change</button>
                </form>

                @if ($business->status !== 'suspended')
                    <form method="POST" action="{{ route('superadmin.businesses.suspend', $business) }}" data-confirm="Suspend {{ $business->name }}? Dashboard and public submissions will be disabled; data is preserved.">
                        @csrf
                        <div class="fw-semibold mb-2 text-danger"><i class="bi bi-slash-circle me-1"></i>Suspend business</div>
                        <div class="input-group input-group-sm">
                            <input name="note" class="form-control" placeholder="Reason (optional)">
                            <button class="btn btn-outline-danger">Suspend</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-1"></i>Business Admin accounts</span>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal"><i class="bi bi-plus-lg me-1"></i>Add admin</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Name</th><th>Login</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($business->adminUsers as $admin)
                        <tr>
                            <td><div class="fw-semibold">{{ $admin->name }}</div><div class="small text-secondary">{{ $admin->email }}</div></td>
                            <td class="small">{{ $admin->username }}</td>
                            <td><span class="badge bg-{{ $admin->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($admin->status) }}</span></td>
                            <td class="table-actions">
                                <form method="POST" action="{{ route('superadmin.businesses.admins.toggle', [$business, $admin]) }}">
                                    @csrf <button class="btn btn-sm btn-light">{{ $admin->status === 'active' ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-secondary small">No admin accounts.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i>Subscription history</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Date</th><th>Action</th><th>Period</th><th>Previous expiry</th><th>By</th><th>Note</th></tr></thead>
                    <tbody>
                    @forelse ($business->subscriptions as $sub)
                        <tr>
                            <td class="small">{{ $sub->created_at ? $sub->created_at->format('M d, Y H:i') : '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($sub->action) }}</span></td>
                            <td class="small">{{ $sub->starts_at->format('M d, Y') }} → {{ $sub->expires_at->format('M d, Y') }}</td>
                            <td class="small">{{ $sub->previous_expires_at ? $sub->previous_expires_at->format('M d, Y') : '—' }}</td>
                            <td class="small">{{ $sub->performer->name ?? 'System' }}</td>
                            <td class="small">{{ $sub->note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary small">No subscription records.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-inbox me-1"></i>Recent customer requests</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Reference</th><th>Customer</th><th>Form</th><th>Status</th><th>Submitted</th></tr></thead>
                    <tbody>
                    @forelse ($recentSubmissions as $sub)
                        <tr>
                            <td class="fw-semibold small">{{ $sub->reference_no }}</td>
                            <td class="small">{{ $sub->customer_name }}<br><span class="text-secondary">{{ $sub->customer_phone }}</span></td>
                            <td class="small">{{ $sub->form_title }}</td>
                            <td><span class="badge bg-secondary">{{ $sub->statusLabel() }}</span></td>
                            <td class="small">{{ $sub->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary small">No requests yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-activity me-1"></i>Recent business activity</div>
            <ul class="list-group list-group-flush">
                @forelse ($recentLogs as $log)
                    <li class="list-group-item small">
                        <strong>{{ $log->user->name ?? 'System' }}</strong> — {{ $log->description }}
                        <span class="text-secondary d-block">{{ $log->created_at ? $log->created_at->format('M d, Y H:i') : '' }} · {{ $log->action }}</span>
                    </li>
                @empty
                    <li class="list-group-item small text-secondary">No activity recorded.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('superadmin.businesses.admins.store', $business) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Business Admin — {{ $business->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Full name *</label><input name="name" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Username *</label><input name="username" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Phone</label><input name="phone" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Password *</label><input type="password" name="password" class="form-control" required minlength="8"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Confirm password *</label><input type="password" name="password_confirmation" class="form-control" required></div>
                    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="amcp"><label class="form-check-label" for="amcp">Require password change on first login</label></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create admin account</button></div>
        </form>
    </div></div>
</div>
@endsection
