@extends('layouts.app')
@section('title', 'Super Admin Dashboard')
@section('subtitle', 'Platform-wide overview')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-blue"><i class="bi bi-buildings"></i></div>
            <div><div class="stat-value">{{ $report['total'] }}</div><div class="stat-label">Registered businesses</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-green"><i class="bi bi-check-circle"></i></div>
            <div><div class="stat-value">{{ $report['active'] }}</div><div class="stat-label">Active businesses</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-amber"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="stat-value">{{ $report['expired'] }}</div><div class="stat-label">Expired businesses</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-red"><i class="bi bi-slash-circle"></i></div>
            <div><div class="stat-value">{{ $report['suspended'] }}</div><div class="stat-label">Suspended businesses</div></div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up me-1"></i>Business registrations (last 6 months)</span>
                <a href="{{ route('superadmin.reports.index') }}" class="btn btn-sm btn-outline-primary">Full reports</a>
            </div>
            <div class="card-body"><canvas id="regChart" height="90"></canvas></div>
        </div>
        <div class="card shadow-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-buildings me-1"></i>Recent businesses</span>
                <a href="{{ route('superadmin.businesses.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Business</th><th>Status</th><th>Expires</th><th>Requests</th><th>Jobs</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($recentBusinesses as $biz)
                        <tr>
                            <td><div class="fw-semibold">{{ $biz->name }}</div><div class="small text-secondary">/{{ $biz->slug }}</div></td>
                            <td><span class="badge bg-{{ $biz->status === 'active' ? 'success' : ($biz->status === 'suspended' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($biz->status) }}</span></td>
                            <td class="small">{{ $biz->subscription_expires_at ? $biz->subscription_expires_at->format('M d, Y') : '—' }}</td>
                            <td>{{ $biz->submissions_count }}</td>
                            <td>{{ $biz->jobs_count }}</td>
                            <td class="table-actions"><a href="{{ route('superadmin.businesses.show', $biz) }}" class="btn btn-sm btn-outline-primary">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-buildings"></i><h5>No businesses yet</h5></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-activity me-1"></i>Platform usage</div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Customer requests</span><strong>{{ $report['total_requests'] }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Jobs</span><strong>{{ $report['total_jobs'] }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Business users</span><strong>{{ $report['total_users'] }}</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="text-secondary">New this month</span><strong>{{ $report['new_registrations'] }}</strong></div>
            </div>
        </div>
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-exclamation-triangle me-1"></i>Expiring within 14 days</div>
            <ul class="list-group list-group-flush">
                @forelse ($report['expiring_soon'] as $biz)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold small">{{ $biz->name }}</div><div class="small text-secondary">{{ $biz->subscription_expires_at->format('M d, Y') }} ({{ $biz->daysUntilExpiry() }} day(s))</div></div>
                        <a href="{{ route('superadmin.businesses.show', $biz) }}" class="btn btn-sm btn-outline-primary">Extend</a>
                    </li>
                @empty
                    <li class="list-group-item small text-secondary">No subscriptions expiring soon.</li>
                @endforelse
            </ul>
        </div>
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-life-preserver me-1"></i>Open support tickets</div>
            <ul class="list-group list-group-flush">
                @forelse ($tickets as $ticket)
                    <li class="list-group-item">
                        <a href="{{ route('superadmin.tickets.show', $ticket) }}" class="fw-semibold small text-decoration-none">{{ $ticket->subject }}</a>
                        <div class="small text-secondary">{{ $ticket->business->name ?? 'Platform' }} · {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</div>
                    </li>
                @empty
                    <li class="list-group-item small text-secondary">No open tickets.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('regChart'), {
  type: 'bar',
  data: { labels: @json($chartMonths), datasets: [{ label: 'Registrations', data: @json($chartCounts), backgroundColor: 'rgba(37,99,235,.75)', borderRadius: 6 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
@endpush
