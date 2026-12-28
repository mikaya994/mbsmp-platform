@extends('layouts.app')
@section('title', 'Reports & Analytics')
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="page-header">
    <div><h1>Reports &amp; Analytics</h1><div class="lead-sm">Requests, staff performance and financial health of your business.</div></div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.reports.export', ['format' => 'pdf', 'from' => request('from'), 'to' => request('to')]) }}" class="btn btn-outline-danger"><i class="bi bi-filetype-pdf me-1"></i>PDF</a>
        <a href="{{ route('admin.reports.export', ['format' => 'xlsx', 'from' => request('from'), 'to' => request('to')]) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
        <a href="{{ route('admin.reports.export', ['format' => 'csv', 'from' => request('from'), 'to' => request('to')]) }}" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
    </div>
</div>
<div class="card shadow-soft mb-4"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Apply filter</button>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-light">Reset (all time)</a>
    </form>
</div></div>
<div class="row g-3 mb-4">
    @foreach ([['Total requests', $report['total_requests'], 'bi-inbox', 'icon-blue'], ['Pending requests', $report['pending_requests'], 'bi-hourglass', 'icon-amber'], ['Completed jobs', $report['completed_jobs'], 'bi-check2-circle', 'icon-green'], ['Cancelled / rejected', $report['cancelled_jobs'], 'bi-x-circle', 'icon-red'], ['Income', $currency . ' ' . number_format($report['income'], 0), 'bi-cash-stack', 'icon-green'], ['Expenses', $currency . ' ' . number_format($report['expenses'], 0), 'bi-receipt', 'icon-red'], ['Profit', $currency . ' ' . number_format($report['profit'], 0), 'bi-graph-up', 'icon-blue'], ['Outstanding', $currency . ' ' . number_format($report['outstanding'], 0), 'bi-exclamation-diamond', 'icon-amber']] as $c)
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
                <div class="stat-icon {{ $c[3] }}"><i class="bi {{ $c[2] }}"></i></div>
                <div><div class="stat-value" style="font-size:1.2rem">{{ $c[1] }}</div><div class="stat-label">{{ $c[0] }}</div></div>
            </div></div>
        </div>
    @endforeach
</div>
<div class="row g-4 mb-4">
    <div class="col-xl-8"><div class="card shadow-soft h-100"><div class="card-header"><i class="bi bi-graph-up me-1"></i>Monthly business performance (12 months)</div><div class="card-body"><canvas id="repMonthly" height="110"></canvas></div></div></div>
    <div class="col-xl-4"><div class="card shadow-soft h-100"><div class="card-header"><i class="bi bi-pie-chart me-1"></i>Requests by status</div><div class="card-body"><canvas id="repStatus" height="220"></canvas></div></div></div>
    <div class="col-xl-6"><div class="card shadow-soft h-100"><div class="card-header"><i class="bi bi-diagram-3 me-1"></i>Requests by category</div><div class="card-body"><canvas id="repCategory" height="160"></canvas></div></div></div>
    <div class="col-xl-6"><div class="card shadow-soft h-100"><div class="card-header"><i class="bi bi-tools me-1"></i>Requests by service</div><div class="card-body"><canvas id="repService" height="160"></canvas></div></div></div>
</div>
<div class="card shadow-soft">
    <div class="card-header"><i class="bi bi-people me-1"></i>Staff performance</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Staff</th><th>Total jobs</th><th>Completed</th><th>In progress</th><th>Cancelled</th></tr></thead>
            <tbody>
            @forelse ($report['staff_performance'] as $row)
                <tr><td class="fw-semibold">{{ $row['name'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['completed'] }}</td><td>{{ $row['in_progress'] }}</td><td>{{ $row['cancelled'] }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-secondary small p-3">No jobs in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
var charts = @json($charts);
new Chart(document.getElementById('repMonthly'), {
  type: 'bar',
  data: { labels: charts.monthly.map(x => x.month), datasets: [
    { label: 'Income', data: charts.monthly.map(x => x.income), backgroundColor: 'rgba(22,163,74,.75)', borderRadius: 4 },
    { label: 'Expenses', data: charts.monthly.map(x => x.expenses), backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 4 }
  ] },
  options: { scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('repStatus'), {
  type: 'doughnut',
  data: { labels: Object.keys(charts.statuses), datasets: [{ data: Object.values(charts.statuses), backgroundColor: ['#2563eb','#0ea5e9','#16a34a','#dc2626','#d97706','#0d9488','#6366f1','#22c55e','#8b5cf6','#14b8a6','#64748b'] }] },
  options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
new Chart(document.getElementById('repCategory'), {
  type: 'bar',
  data: { labels: Object.keys(charts.categories), datasets: [{ label: 'Requests', data: Object.values(charts.categories), backgroundColor: 'rgba(37,99,235,.75)', borderRadius: 5 }] },
  options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('repService'), {
  type: 'bar',
  data: { labels: Object.keys(charts.services), datasets: [{ label: 'Requests', data: Object.values(charts.services), backgroundColor: 'rgba(13,148,136,.75)', borderRadius: 5 }] },
  options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
@endpush
