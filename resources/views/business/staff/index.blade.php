@extends('layouts.app')
@section('title', 'Staff Accounts')
@section('content')
<div class="page-header">
    <div><h1>Staff Accounts</h1><div class="lead-sm">Create logins for your team, assign roles and control module access.</div></div>
    <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add Staff</a>
</div>
<div class="card shadow-soft mb-4">
    <div class="card-header"><i class="bi bi-shield-check me-1"></i>Business Admins</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Username</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($admins as $admin)
                <tr><td class="fw-semibold">{{ $admin->name }}</td><td>{{ $admin->email }}</td><td>{{ $admin->username }}</td><td><span class="badge bg-{{ $admin->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($admin->status) }}</span></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:200px"><label class="form-label small fw-semibold">Search staff</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email or username"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Search</button>
        <a href="{{ route('admin.staff.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Staff member</th><th>Login</th><th>Roles</th><th>Status</th><th class="table-actions">Actions</th></tr></thead>
            <tbody>
            @forelse ($staff as $member)
                <tr>
                    <td><div class="fw-semibold">{{ $member->name }}</div><div class="small text-secondary">{{ $member->email }} @if ($member->phone) · {{ $member->phone }} @endif</div></td>
                    <td class="small">{{ $member->username }}</td>
                    <td>@forelse ($member->roles as $role)<span class="badge bg-light text-dark border me-1">{{ $role->name }}</span>@empty <span class="small text-secondary">No role assigned</span> @endforelse</td>
                    <td><span class="badge bg-{{ $member->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($member->status) }}</span>@if ($member->must_change_password) <span class="badge bg-warning text-dark">Must change password</span>@endif</td>
                    <td class="table-actions">
                        <a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" class="d-inline" data-confirm="Deactivate staff account {{ $member->name }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-person-x"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-person-badge"></i><h5>No staff accounts</h5><p class="mb-0">Add your first staff member and assign a role.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $staff->links() }}</div>
@endsection
