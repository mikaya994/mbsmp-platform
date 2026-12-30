@extends('layouts.app')
@section('title', 'Users & Accounts')
@section('content')
<div class="page-header">
    <div><h1>Users &amp; Accounts</h1><div class="lead-sm">Every registered user across the platform. Passwords are stored securely hashed and are never visible to anyone.</div></div>
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach (['all' => 'All', 'active' => 'Active', 'blocked' => 'Blocked', 'suspended' => 'Suspended', 'disabled' => 'Disabled'] as $key => $label)
        <a href="{{ route('superadmin.users.index', array_merge(request()->except(['status', 'page']), $key === 'all' ? [] : ['status' => $key])) }}"
           class="btn btn-sm {{ (request('status') ?: 'all') === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ $label }} <span class="badge bg-light text-dark ms-1">{{ $statusCounts[$key] }}</span>
        </a>
    @endforeach
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small fw-semibold">Search</label>
            <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, username, email, business, role"></div>
        <div class="col-md-2"><label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (['active', 'blocked', 'suspended', 'disabled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label small fw-semibold">Role</label>
            <select name="role" class="form-select">
                <option value="">All roles</option>
                @foreach (['super_admin' => 'Super Admin', 'business_admin' => 'Business Admin', 'staff' => 'Staff'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label small fw-semibold">Business</label>
            <select name="business_id" class="form-select">
                <option value="">All businesses</option>
                @foreach ($businesses as $b)
                    <option value="{{ $b->id }}" @selected((string) request('business_id') === (string) $b->id)>{{ $b->name }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('superadmin.users.index') }}" class="btn btn-light">Reset</a>
        </div>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>User</th><th>Username</th><th>Email</th><th>Role</th><th>Business</th><th>Created</th><th>Last login</th><th>Status</th><th>Password</th><th></th>
            </tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><div class="fw-semibold">{{ $user->name }}</div>@if ($user->is_demo)<span class="badge bg-warning text-dark">DEMO</span>@endif</td>
                    <td><code>{{ $user->username ?: '—' }}</code></td>
                    <td class="small">{{ $user->email }}</td>
                    <td class="small">{{ __('app.roles.' . $user->role) }}</td>
                    <td class="small">{{ $user->business ? $user->business->name : 'Platform' }}</td>
                    <td class="small text-nowrap">{{ $user->created_at ? $user->created_at->format('M d, Y') : '—' }}</td>
                    <td class="small text-nowrap">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</td>
                    <td><span class="badge bg-{{ $user->status === 'active' ? 'success' : ($user->status === 'disabled' ? 'secondary' : 'danger') }}">{{ ucfirst($user->status) }}</span></td>
                    <td><span class="badge bg-dark">Hashed — hidden</span></td>
                    <td class="text-end"><a href="{{ route('superadmin.users.show', $user) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-gear me-1"></i>Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="empty-state"><i class="bi bi-people"></i><h5>No users found</h5><p class="mb-0">Try different filters.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
