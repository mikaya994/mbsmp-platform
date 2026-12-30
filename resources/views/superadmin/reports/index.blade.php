@extends('layouts.app')
@section('title', 'Platform Reports')
@section('content')
<div class="page-header">
    <div><h1>Platform Reports &amp; Analytics</h1><div class="lead-sm">System-wide business, subscription and usage statistics.</div></div>
    <a href="{{ route('superadmin.reports.export') }}" class="btn btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
</div>
<form method="GET" class="card shadow-soft mb-4"><div class="card-body">
    <div class="filter-bar">
        <div><label class="form-label small fw-semibold">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Apply filter</button>
        <a href="{{ route('superadmin.reports.index') }}" class="btn btn-light">Reset</a>
    </div>
</div></form>
<div class="row g-3 mb-4">
    @foreach ([['Total businesses', $report['total'], 'bi-buildings', 'icon-blue'], ['Active', $report['active'], 'bi-check-circle', 'icon-green'], ['Expired', $report['expired'], 'bi-hourglass-split', 'icon-amber'], ['Suspended', $report['suspended'], 'bi-slash-circle', 'icon-red'], ['Requests (all time)', $report['total_requests'], 'bi-inbox', 'icon-purple'], ['New registrations', $report['new_registrations'], 'bi-person-plus', 'icon-teal']] as $card)
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card stat-card shadow-soft"><div class="card-body">
                <div class="stat-icon {{ $card[3] }} mb-2"><i class="bi {{ $card[2] }}"></i></div>
                <div class="stat-value">{{ $card[1] }}</div><div class="stat-label">{{ $card[0] }}</div>
            </div></div>
        </div>
    @endforeach
</div>
<div class="row g-4">
    <div class="col-xl-7">
        <div class="card shadow-soft h-100">
            <div class="card-header"><i class="bi bi-graph-up me-1"></i>New business registrations by month</div>
            <div class="card-body"><canvas id="regMonthChart" height="130"></canvas></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card shadow-soft h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-1"></i>Subscription status distribution</div>
            <div class="card-body"><canvas id="statusChart" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-table me-1"></i>Business usage statistics</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Business</th><th>Status</th><th>Expiry</th><th>Users</th><th>Requests</th><th>Jobs</th></tr></thead>
                    <tbody>
                    @foreach ($report['usage'] as $biz)
                        <tr>
                            <td class="fw-semibold">{{ $biz->name }}</td>
                            <td><span class="badge bg-{{ $biz->status === 'active' ? 'success' : ($biz->status === 'suspended' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($biz->status) }}</span></td>
                            <td class="small">{{ $biz->subscription_expires_at ? $biz->subscription_expires_at->format('M d, Y') : '—' }}</td>
                            <td>{{ $biz->users_count }}</td>
                            <td>{{ $biz->submissions_count }}</td>
                            <td>{{ $biz->jobs_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('regMonthChart'), {
  type: 'line',
  data: { labels: @json($chart['labels']), datasets: [{ label: 'Registrations', data: @json($chart['data']), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.15)', fill: true, tension: .35, pointRadius: 4 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: { labels: ['Active', 'Expired', 'Suspended'], datasets: [{ data: [{{ $report['active'] }}, {{ $report['expired'] }}, {{ $report['suspended'] }}], backgroundColor: ['#16a34a', '#d97706', '#dc2626'] }] },
  options: { plugins: { legend: { position: 'bottom' } } }
});
</script>
@endpush
