@extends('layouts.app')
@section('title', 'Users & Accounts')
@section('content')
<div class="page-header">
    <div><h1>Users &amp; Accounts</h1><div class="lead-sm">Every registered account across the platform with its username and current password. Click the eye to reveal, copy it, or open <strong>Manage</strong> to set a new password.</div></div>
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
                    <td><div class="fw-semibold">{{ $user->name }}</div></td>
                    <td><code>{{ $user->username ?: '—' }}</code></td>
                    <td class="small">{{ $user->email }}</td>
                    <td class="small">{{ __('app.roles.' . $user->role) }}</td>
                    <td class="small">{{ $user->business ? $user->business->name : 'Platform' }}</td>
                    <td class="small text-nowrap">{{ $user->created_at ? $user->created_at->format('M d, Y') : '—' }}</td>
                    <td class="small text-nowrap">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</td>
                    <td><span class="badge bg-{{ $user->status === 'active' ? 'success' : ($user->status === 'disabled' ? 'secondary' : 'danger') }}">{{ ucfirst($user->status) }}</span></td>
                    <td class="text-nowrap">
                        @php($plain = $user->plainPassword())
                        @if ($plain !== null)
                            <span class="d-inline-flex align-items-center gap-1">
                                <code class="sa-pw" data-pw="{{ $plain }}" style="min-width:84px;display:inline-block">••••••••</code>
                                <button type="button" class="btn btn-sm btn-light sa-pw-toggle" title="Show / hide password" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light sa-pw-copy" data-pw="{{ $plain }}" title="Copy password" aria-label="Copy password"><i class="bi bi-clipboard"></i></button>
                            </span>
                        @else
                            <span class="badge bg-secondary" title="Password was set before this feature existed">Not recorded</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('superadmin.users.show', $user) }}#set-password" class="btn btn-sm btn-outline-secondary" title="Change password"><i class="bi bi-key"></i></a>
                        <a href="{{ route('superadmin.users.show', $user) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-gear me-1"></i>Manage</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="empty-state"><i class="bi bi-people"></i><h5>No users found</h5><p class="mb-0">Try different filters.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
<script>
document.addEventListener('click', function (ev) {
    var toggle = ev.target.closest('.sa-pw-toggle');
    if (toggle) {
        var code = toggle.parentElement.querySelector('.sa-pw');
        var icon = toggle.querySelector('i');
        if (!code) return;
        var showing = code.dataset.shown === '1';
        code.textContent = showing ? '••••••••' : code.dataset.pw;
        code.dataset.shown = showing ? '0' : '1';
        if (icon) icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
        return;
    }
    var copy = ev.target.closest('.sa-pw-copy');
    if (copy) {
        var pw = copy.dataset.pw || '';
        var done = function () {
            var icon = copy.querySelector('i');
            if (icon) icon.className = 'bi bi-check2';
            if (window.bootstrap && bootstrap.Toast) { /* silent */ }
            setTimeout(function () { if (icon) icon.className = 'bi bi-clipboard'; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(pw).then(done, function () { window.prompt('Copy password:', pw); });
        } else {
            window.prompt('Copy password:', pw);
        }
    }
});
</script>
@endsection
