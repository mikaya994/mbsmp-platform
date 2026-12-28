@extends('layouts.app')
@section('title', 'Finance & Profit / Loss')
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Today</div><div class="stat-value">{{ number_format($summary['today']['income'], 0) }}</div><div class="stat-hint">Income · Expenses {{ number_format($summary['today']['expenses'], 0) }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">This week</div><div class="stat-value">{{ number_format($summary['week']['income'], 0) }}</div><div class="stat-hint">Income · Expenses {{ number_format($summary['week']['expenses'], 0) }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">This month</div><div class="stat-value">{{ number_format($summary['month']['income'], 0) }}</div><div class="stat-hint">Income · Expenses {{ number_format($summary['month']['expenses'], 0) }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Outstanding balances</div><div class="stat-value text-danger">{{ number_format($summary['outstanding'], 0) }}</div><div class="stat-hint">Across active jobs</div></div></div></div>
</div>

<div class="card shadow-soft mb-4"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">Payment method</label><select name="method" class="form-select"><option value="">All methods</option>@foreach (\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected($method === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="form-label small fw-semibold">Recorded by</label><select name="staff_id" class="form-select"><option value="">Anyone</option>@foreach ($staff as $member)<option value="{{ $member->id }}" @selected((string) $staffId === (string) $member->id)>{{ $member->name }}</option>@endforeach</select></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Apply filter</button>
        <a href="{{ route('admin.finance.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card shadow-soft border-start border-4 border-success"><div class="card-body"><div class="stat-label">Income in period</div><div class="stat-value text-success">{{ $currency }} {{ number_format($income, 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card shadow-soft border-start border-4 border-danger"><div class="card-body"><div class="stat-label">Expenses in period</div><div class="stat-value text-danger">{{ $currency }} {{ number_format($expenses, 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card shadow-soft border-start border-4 border-primary"><div class="card-body"><div class="stat-label">Net profit / loss</div><div class="stat-value {{ $income - $expenses >= 0 ? 'text-primary' : 'text-danger' }}">{{ $currency }} {{ number_format($income - $expenses, 2) }}</div></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-soft h-100"><div class="card-header"><i class="bi bi-graph-up me-1"></i>Income, expenses &amp; profit (last 12 months)</div><div class="card-body"><canvas id="financeChart" height="110"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-soft mb-4"><div class="card-header"><i class="bi bi-credit-card me-1"></i>Income by method (period)</div>
            <ul class="list-group list-group-flush">
                @forelse ($byMethod as $methodKey => $total)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ ucwords(str_replace('_', ' ', $methodKey)) }}</span><strong>{{ $currency }} {{ number_format((float) $total, 2) }}</strong></li>
                @empty
                    <li class="list-group-item small text-secondary">No confirmed payments in this period.</li>
                @endforelse
            </ul>
        </div>
        <div class="card shadow-soft"><div class="card-header"><i class="bi bi-tags me-1"></i>Expenses by category (period)</div>
            <ul class="list-group list-group-flush">
                @forelse ($byExpenseCategory as $name => $total)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $name }}</span><strong>{{ $currency }} {{ number_format((float) $total, 2) }}</strong></li>
                @empty
                    <li class="list-group-item small text-secondary">No expenses in this period.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="card shadow-soft">
    <div class="card-header"><i class="bi bi-exclamation-diamond me-1"></i>Outstanding balances ({{ $outstandingJobs->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Reference</th><th>Job</th><th>Assignee</th><th>Price</th><th>Paid</th><th>Balance</th><th>Payment status</th></tr></thead>
            <tbody>
            @forelse ($outstandingJobs as $job)
                <tr>
                    <td class="fw-semibold small">{{ $job->submission->reference_no ?? '—' }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($job->title, 45) }}</td>
                    <td class="small">{{ $job->assignee->name ?? 'Unassigned' }}</td>
                    <td class="small">{{ $currency }} {{ number_format((float) $job->price, 2) }}</td>
                    <td class="small">{{ $currency }} {{ number_format($job->computed_paid, 2) }}</td>
                    <td class="small fw-semibold text-danger">{{ $currency }} {{ number_format($job->computed_balance, 2) }}</td>
                    <td><span class="badge bg-warning text-dark">{{ $job->paymentStatusLabel() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary small p-3">No outstanding balances. </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('financeChart'), {
  type: 'line',
  data: {
    labels: @json(collect($monthly)->pluck('month')),
    datasets: [
      { label: 'Income', data: @json(collect($monthly)->pluck('income')), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,.12)', fill: true, tension: .3 },
      { label: 'Expenses', data: @json(collect($monthly)->pluck('expenses')), borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,.1)', fill: true, tension: .3 },
      { label: 'Profit', data: @json(collect($monthly)->pluck('profit')), borderColor: '#2563eb', borderDash: [5,4], tension: .3 }
    ]
  },
  options: { scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
