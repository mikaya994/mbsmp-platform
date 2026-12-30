@extends('layouts.demo')
@section('title', 'Public Demo & Live Testing Access')
@section('content')
<div class="text-center mb-4">
    <span class="badge bg-warning text-dark fs-6 mb-2">DEMO MODE — sample data only</span>
    <h1 class="fw-bold">Try the Multi-Business Service Platform live</h1>
    <p class="text-secondary mb-1">Explore every dashboard with realistic demo data. Sign in with one click as any role — no registration needed.</p>
    <p class="small text-secondary mb-0">Direct URL: <code>{{ url('/demo') }}</code> · Login page: <a href="{{ route('login') }}">{{ url('/login') }}</a></p>
</div>

@if (! $businesses->count() && ! \App\Services\DemoService::demoUser('super-admin'))
    <div class="alert alert-warning">Demo data is not seeded yet. Sign in as Super Admin and open <strong>Demo Environment → Reset Demo Data</strong>.</div>
@endif

<div class="row g-3 mb-4">
    @foreach ($accounts as $acc)
        <div class="col-md-4">
            <div class="card shadow-soft h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h2 class="h5 fw-bold mb-0">{{ $acc['role_label'] }}</h2>
                        <span class="badge bg-warning text-dark">DEMO</span>
                    </div>
                    <div class="small text-secondary mb-2">{{ $acc['name'] }}</div>
                    <div class="bg-light border rounded p-2 small mb-3">
                        <div>Username: <code>{{ $acc['username'] }}</code></div>
                        <div>Email: <code>{{ $acc['email'] }}</code></div>
                        <div>Password: <code>{{ $acc['password'] }}</code></div>
                    </div>
                    <div class="small text-secondary flex-grow-1 mb-3"><strong>What you can do:</strong> {{ $acc['permissions'] }}</div>
                    <form method="POST" action="{{ route($acc['login_route'], ['role' => $acc['login_role']]) }}" class="d-grid">
                        @csrf
                        <button class="btn btn-primary fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in as {{ $acc['role_label'] }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-soft mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-buildings me-1"></i>Sample businesses (multi-business data isolation)</div>
    <div class="card-body">
        <div class="row g-3">
            @forelse ($businesses as $b)
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="fw-semibold">{{ $b->name }}</div>
                        <div class="small text-secondary mb-2">{{ $b->categories_count }} categories · {{ $b->services_count }} services · {{ $b->submissions_count }} sample requests</div>
                        <div class="small">Status: <span class="badge bg-{{ $b->status === 'active' ? 'success' : 'warning text-dark' }}">{{ ucfirst($b->status) }}</span></div>
                        <a class="btn btn-sm btn-outline-primary mt-2" href="{{ url('/' . $b->slug) }}" target="_blank">Open public site <i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                </div>
            @empty
                <div class="col-12 small text-secondary">Demo businesses will appear after Reset Demo Data.</div>
            @endforelse
        </div>
        <div class="small text-secondary mt-3">Each business can only see its own records. The Business Admin demo account belongs to ApplicationConnect Center; a second demo business (AutoCare Garage &amp; Car Hire — <code>autocareadmin</code> / <code>Admin@12345</code>) proves tenant isolation.</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-soft h-100"><div class="card-body small">
            <h3 class="h6 fw-bold"><i class="bi bi-signpost-split me-1"></i>How to test</h3>
            <ol class="mb-0">
                <li>Click a quick sign-in button above (or open <a href="{{ route('login') }}">/login</a> and type the username + password).</li>
                <li>Explore Dashboards, Requests, Jobs, Finance, Reports, Users &amp; Accounts.</li>
                <li>Test Forgot Password: request a code, then open the <a href="{{ route('demo.inbox') }}">Demo Inbox</a> to read the 6-digit OTP email (valid 5 minutes, one use).</li>
                <li>Try deleting a record or editing Platform Settings as a demo account — it is blocked on purpose.</li>
                <li>Super Admin can restore everything from <strong>Demo Environment → Reset Demo Data</strong>.</li>
            </ol>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-soft h-100"><div class="card-body small">
            <h3 class="h6 fw-bold"><i class="bi bi-shield-check me-1"></i>Demo safety rules</h3>
            <ul class="mb-0">
                <li>All records shown are sample demo data marked with the DEMO MODE banner.</li>
                <li>Demo accounts cannot delete records or change critical platform/business settings.</li>
                <li>Demo users only see their own demo business (and the demo Super Admin only sees demo businesses/users).</li>
                <li>Passwords are stored hashed — nobody can view them.</li>
                <li>Mobile API: same backend auth, including OTP recovery (<code>/api/v1/auth/forgot-password</code>).</li>
            </ul>
        </div></div>
    </div>
</div>
@endsection
