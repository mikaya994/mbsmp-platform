@extends('layouts.app')
@section('title', 'Demo Environment')
@section('content')
<div class="page-header">
    <div><h1>Public Demo Environment</h1><div class="lead-sm">Restore demo records, review demo accounts and confirm demo-mode protections.</div></div>
    <a href="{{ route('demo.index') }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Open public demo page</a>
</div>

@unless ($demoEnabled)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>DEMO_MODE is currently <strong>off</strong> in this environment. Set <code>DEMO_MODE=true</code> to show the public demo page, quick logins and the DEMO MODE banner.</div>
@endunless

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i>Reset Demo Data</div>
            <div class="card-body">
                <p class="small text-secondary">Restores the demo businesses and demo accounts to their seeded sample state. <strong>Only demo records are rebuilt</strong> — non-demo (production) businesses, users and history are never touched. Available to Super Admin only.</p>
                <div class="d-flex gap-3 small mb-3">
                    <span class="badge bg-light text-dark border">Demo businesses: {{ $demoBusinesses->count() }}</span>
                    <span class="badge bg-light text-dark border">Demo users: {{ $demoUsers->count() }}</span>
                    <span class="badge bg-light text-dark border">Demo requests: {{ $demoRequests }}</span>
                </div>
                <form method="POST" action="{{ route('superadmin.demo.reset') }}" onsubmit="return confirm('Restore all demo businesses, users and records to the seeded sample data?');">
                    @csrf
                    <label class="form-label small fw-semibold" for="confirm">Type <code>RESET</code> to confirm</label>
                    <div class="input-group">
                        <input name="confirm" id="confirm" class="form-control" placeholder="RESET" required pattern="RESET" autocomplete="off">
                        <button class="btn btn-warning fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Reset Demo Data</button>
                    </div>
                    @error('confirm')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </form>
            </div>
        </div>
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-buildings me-1"></i>Sample demo businesses (multi-tenant isolation)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Business</th><th>Public site</th><th>Status</th><th>Users</th><th>Services</th><th>Requests</th></tr></thead>
                    <tbody>
                    @forelse ($demoBusinesses as $b)
                        <tr>
                            <td><strong>{{ $b->name }}</strong><div class="small text-secondary">/{{ $b->slug }}</div></td>
                            <td class="small"><a href="{{ url('/' . $b->slug) }}" target="_blank">{{ $b->slug }} <i class="bi bi-box-arrow-up-right"></i></a></td>
                            <td><span class="badge bg-{{ $b->status === 'active' ? 'success' : 'warning text-dark' }}">{{ ucfirst($b->status) }}</span></td>
                            <td>{{ $b->users_count }}</td><td>{{ $b->services_count }}</td><td>{{ $b->submissions_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="small text-secondary p-3">No demo businesses found. Use Reset Demo Data to recreate them.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-key me-1"></i>Public demo accounts</div>
            <div class="card-body">
                @foreach ($accounts as $acc)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="fw-semibold">{{ $acc['role_label'] }} <span class="badge bg-warning text-dark">DEMO</span></div>
                        <div>Username: <code>{{ $acc['username'] }}</code> · Password: <code>{{ $acc['password'] }}</code></div>
                        <div class="text-secondary">{{ $acc['permissions'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-shield-check me-1"></i>Demo protections</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>DEMO MODE label shown across the app</li>
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>Demo accounts cannot delete records</li>
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>Platform &amp; business settings are read-only for demo accounts</li>
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>Demo Super Admin can only see demo businesses and demo users</li>
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>Business tenants are isolated by tenant scope</li>
                <li class="list-group-item"><i class="bi bi-check2-circle text-success me-1"></i>Reset Demo Data is Super Admin only</li>
            </ul>
        </div>
    </div>
</div>
@endsection
