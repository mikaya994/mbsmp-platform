@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('content')
<div class="page-header">
    <div><h1>Roles &amp; Permissions</h1><div class="lead-sm">Control which modules each staff role can access.</div></div>
    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Role</a>
</div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Role</th><th>Description</th><th>Permissions</th><th>Staff</th><th>Type</th><th class="table-actions">Actions</th></tr></thead>
            <tbody>
            @forelse ($roles as $role)
                <tr>
                    <td class="fw-semibold">{{ $role->name }}</td>
                    <td class="small text-secondary">{{ $role->description ?: '—' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $role->permissions_count }} permission(s)</span></td>
                    <td>{{ $role->users_count }}</td>
                    <td><span class="badge bg-{{ $role->is_system ? 'info text-dark' : 'secondary' }}">{{ $role->is_system ? 'Built-in' : 'Custom' }}</span></td>
                    <td class="table-actions">
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        @unless ($role->is_system)
                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline" data-confirm="Delete role '{{ $role->name }}'?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-shield-lock"></i><h5>No roles defined</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
