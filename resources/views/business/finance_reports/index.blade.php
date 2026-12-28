@extends('layouts.app')
@section('title', __('finance.reports.title'))
@php
    $currency = auth()->user()->business->settings->currency;
    $t = $report['totals'];
    $qs = array_filter(array_merge(request()->query(), ['period' => $period]));
    $exportQuery = function ($format) use ($qs) { return array_merge($qs, ['format' => $format]); };
    $periodLabels = ['daily' => __('finance.reports.daily'), 'weekly' => __('finance.reports.weekly'), 'monthly' => __('finance.reports.monthly'), 'annual' => __('finance.reports.annual')];
@endphp
@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('finance.reports.title') }}</h1>
        <div class="lead-sm">{{ __('finance.reports.lead') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.finance-reports.export', $exportQuery('pdf')) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-filetype-pdf me-1"></i>{{ __('finance.reports.export_pdf') }}</a>
        <a href="{{ route('admin.finance-reports.export', $exportQuery('xlsx')) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('finance.reports.export_excel') }}</a>
        <a href="{{ route('admin.finance-reports.export', $exportQuery('csv')) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>{{ __('finance.reports.export_csv') }}</a>
    </div>
</div>

<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">{{ __('finance.reports.period') }}</label>
            <select name="period" class="form-select">
                @foreach ($periodLabels as $k => $label)<option value="{{ $k }}" @selected($period === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.from') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.to') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.service') }}</label>
            <select name="service_id" class="form-select"><option value="">{{ __('app.common.all_services') }}</option>
                @foreach ($services as $svc)<option value="{{ $svc->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $svc->id)>{{ $svc->localized('name') }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.category') }}</label>
            <select name="category_id" class="form-select"><option value="">{{ __('app.common.all_categories') }}</option>
                @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.method') }}</label>
            <select name="method" class="form-select"><option value="">{{ __('app.common.all_methods') }}</option>
                @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)<option value="{{ $k }}" @selected(($filters['method'] ?? null) === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.staff') }}</label>
            <select name="staff_id" class="form-select"><option value="">{{ __('app.common.all_staff') }}</option>
                @foreach ($staff as $st)<option value="{{ $st->id }}" @selected((string) ($filters['staff_id'] ?? '') === (string) $st->id)>{{ $st->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>{{ __('finance.reports.generate') }}</button>
        <a href="{{ route('admin.finance-reports.index') }}" class="btn btn-light">{{ __('app.common.reset') }}</a>
    </form>
</div></div>

<div class="alert alert-light border small finance-note"><i class="bi bi-info-circle me-1"></i><strong>{{ __('finance.reports.description') }}:</strong> {{ __('finance.reports.description_text') }}</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label">{{ __('finance.reports.revenue') }}</div>
        <div class="stat-value text-success">{{ $currency }} {{ number_format($t['revenue'], 2) }}</div>
        <small class="text-secondary">{{ $report['incomes']->count() }} {{ __('finance.reports.income_tx') }}</small>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label">{{ __('finance.reports.operating_expenses') }}</div>
        <div class="stat-value text-danger">{{ $currency }} {{ number_format($t['operating_expenses'], 2) }}</div>
        <small class="text-secondary">{{ $report['expenses']->count() }} {{ __('finance.reports.expense_tx') }}</small>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label">{{ __('finance.reports.operating_profit') }}</div>
        <div class="stat-value {{ $t['operating_profit'] >= 0 ? 'text-primary' : 'text-danger' }}">{{ $currency }} {{ number_format($t['operating_profit'], 2) }}</div>
        <small class="text-secondary">{{ __('finance.reports.operating_profit_formula') }}</small>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label">{{ __('finance.reports.stock_purchases') }}</div>
        <div class="stat-value text-warning-emphasis">{{ $currency }} {{ number_format($t['stock_purchases'], 2) }}</div>
        <small class="text-secondary">{{ __('finance.reports.stock_paid') }}: {{ number_format($t['stock_purchases_paid'], 2) }} · {{ __('finance.reports.stock_outstanding') }}: {{ number_format($t['stock_purchases_outstanding'], 2) }}</small>
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.cash_opening') }}</div>
        <div class="fw-bold">{{ $currency }} {{ number_format($t['opening'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.cash_received') }}</div>
        <div class="fw-bold text-success">{{ $currency }} {{ number_format($t['cash_received'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.cash_spent') }}</div>
        <div class="fw-bold text-danger">{{ $currency }} {{ number_format($t['cash_spent'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.cash_net') }}</div>
        <div class="fw-bold {{ $t['net_cash_movement'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format($t['net_cash_movement'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.cash_closing') }}</div>
        <div class="fw-bold text-primary">{{ $currency }} {{ number_format($t['closing'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-soft h-100"><div class="card-body report-kpi">
        <div class="stat-label small text-secondary">{{ __('finance.reports.outstanding') }}</div>
        <div class="fw-bold text-danger">{{ $currency }} {{ number_format($t['outstanding'], 2) }}</div>
    </div></div></div>
</div>

<div class="card shadow-soft mb-3"><div class="card-header"><i class="bi bi-bar-chart-line me-1"></i>{{ __('finance.reports.by_period') }} ({{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }})</div>
    <div class="card-body"><canvas id="financeReportChart" height="90"></canvas></div>
</div>

<div class="card shadow-soft mb-3">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead><tr>
                <th>{{ __('finance.reports.period_col') }}</th>
                <th class="text-end">{{ __('finance.reports.income_col') }}</th>
                <th class="text-end">{{ __('finance.reports.expense_col') }}</th>
                <th class="text-end">{{ __('finance.reports.profit_col') }}</th>
                <th class="text-end">{{ __('finance.reports.stock_col') }}</th>
                <th class="text-end">{{ __('finance.reports.stock_paid_col') }}</th>
                <th class="text-end">{{ __('finance.reports.net_cash_col') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($report['series'] as $row)
                <tr>
                    <td class="small fw-semibold">{{ $row['label'] }}</td>
                    <td class="small text-end text-success">{{ number_format($row['income'], 2) }}</td>
                    <td class="small text-end text-danger">{{ number_format($row['expenses'], 2) }}</td>
                    <td class="small text-end fw-semibold">{{ number_format($row['profit'], 2) }}</td>
                    <td class="small text-end">{{ number_format($row['stock'], 2) }}</td>
                    <td class="small text-end">{{ number_format($row['stock_paid'], 2) }}</td>
                    <td class="small text-end {{ $row['net_cash'] >= 0 ? '' : 'text-danger' }}">{{ number_format($row['net_cash'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card shadow-soft h-100">
        <div class="card-header"><i class="bi bi-cash-stack me-1"></i>{{ __('finance.reports.by_service') }}</div>
        <ul class="list-group list-group-flush">
            @forelse ($report['by_service'] as $name => $total)
                <li class="list-group-item d-flex justify-content-between"><span>{{ $name }}</span><strong>{{ $currency }} {{ number_format($total, 2) }}</strong></li>
            @empty
                <li class="list-group-item small text-secondary">{{ __('finance.reports.no_data') }}</li>
            @endforelse
        </ul>
    </div></div>
    <div class="col-lg-6"><div class="card shadow-soft h-100">
        <div class="card-header"><i class="bi bi-tags me-1"></i>{{ __('finance.reports.by_category') }}</div>
        <ul class="list-group list-group-flush">
            @forelse ($report['by_category'] as $name => $total)
                <li class="list-group-item d-flex justify-content-between"><span>{{ $name }}</span><strong>{{ $currency }} {{ number_format($total, 2) }}</strong></li>
            @empty
                <li class="list-group-item small text-secondary">{{ __('finance.reports.no_data') }}</li>
            @endforelse
        </ul>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card shadow-soft h-100">
        <div class="card-header"><i class="bi bi-credit-card me-1"></i>{{ __('finance.reports.by_method') }}</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>{{ __('app.common.method') }}</th><th class="text-end">{{ __('finance.reports.income_col') }}</th><th class="text-end">{{ __('finance.reports.expenses_col') }}</th></tr></thead>
            <tbody>
            @php $methods = array_unique(array_merge(array_keys($report['income_by_method']), array_keys($report['expense_by_method']))); @endphp
            @forelse ($methods as $m)
                <tr>
                    <td class="small">{{ \App\Support\PaymentMethods::label($m) }}</td>
                    <td class="small text-end">{{ number_format($report['income_by_method'][$m] ?? 0, 2) }}</td>
                    <td class="small text-end">{{ number_format($report['expense_by_method'][$m] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
    <div class="col-lg-6"><div class="card shadow-soft h-100">
        <div class="card-header"><i class="bi bi-people me-1"></i>{{ __('finance.reports.by_staff') }}</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>{{ __('finance.reports.staff_col') }}</th><th class="text-end">{{ __('finance.reports.income_col') }}</th><th class="text-end">{{ __('finance.reports.expense_col') }}</th></tr></thead>
            <tbody>
            @forelse ($report['by_staff'] as $name => $row)
                <tr>
                    <td class="small">{{ $name }}</td>
                    <td class="small text-end">{{ number_format($row['income'] ?? 0, 2) }}</td>
                    <td class="small text-end">{{ number_format($row['expenses'] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</div>

<div class="card shadow-soft mb-3">
    <div class="card-header"><i class="bi bi-receipt me-1"></i>{{ __('finance.reports.expense_tx') }} ({{ $report['expenses']->count() }})</div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>{{ __('app.common.date') }}</th><th>{{ __('app.common.description') }}</th><th>{{ __('app.common.category') }}</th><th class="text-end">{{ __('app.common.amount') }}</th><th>{{ __('app.common.method') }}</th><th>{{ __('app.common.recorded_by') }}</th></tr></thead>
        <tbody>
        @forelse ($report['expenses'] as $e)
            <tr>
                <td class="small text-nowrap">{{ $e->expense_date->format('M d, Y') }}</td>
                <td class="small">{{ $e->title }}@if ($e->supplier)<span class="text-secondary"> · {{ $e->supplier }}</span>@endif</td>
                <td class="small">{{ $e->category ? $e->category->localized('name') : __('finance.reports.uncategorized') }}</td>
                <td class="small text-end">{{ number_format((float) $e->amount, 2) }}</td>
                <td class="small">{{ \App\Support\PaymentMethods::label($e->payment_method) }}</td>
                <td class="small">{{ $e->recorder->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="card shadow-soft mb-3">
    <div class="card-header"><i class="bi bi-box-seam me-1"></i>{{ __('finance.reports.stock_tx') }} ({{ $report['purchases']->count() }})</div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>{{ __('finance.purchases.purchase_date') }}</th><th>{{ __('finance.purchases.product') }}</th><th class="text-end">{{ __('finance.purchases.quantity') }}</th><th class="text-end">{{ __('finance.purchases.total_cost') }}</th><th class="text-end">{{ __('finance.purchases.paid') }}</th><th>{{ __('finance.purchases.payment_status') }}</th><th>{{ __('finance.purchases.supplier') }}</th></tr></thead>
        <tbody>
        @forelse ($report['purchases'] as $p)
            <tr>
                <td class="small text-nowrap">{{ $p->purchase_date->format('M d, Y') }}</td>
                <td class="small">{{ $p->product_name }}</td>
                <td class="small text-end">{{ rtrim(rtrim(number_format((float) $p->quantity, 2), '0'), '.') }} {{ $p->unit }}</td>
                <td class="small text-end">{{ number_format((float) $p->total_cost, 2) }}</td>
                <td class="small text-end">{{ number_format((float) $p->amount_paid, 2) }}</td>
                <td class="small">{{ $p->paymentStatusLabel() }}</td>
                <td class="small">{{ $p->supplier ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="card shadow-soft">
    <div class="card-header"><i class="bi bi-cash-stack me-1"></i>{{ __('finance.reports.income_tx') }} ({{ $report['incomes']->count() }})</div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>{{ __('finance.income.received_at') }}</th><th>{{ __('app.common.service') }}</th><th class="text-end">{{ __('app.common.amount') }}</th><th>{{ __('app.common.method') }}</th><th>{{ __('app.common.recorded_by') }}</th></tr></thead>
        <tbody>
        @forelse ($report['incomes'] as $tx)
            <tr>
                <td class="small text-nowrap">{{ $tx->transaction_at->format('M d, Y H:i') }}</td>
                <td class="small">{{ $tx->service ? $tx->service->localized('name') : $tx->service_name }}</td>
                <td class="small text-end">{{ number_format((float) $tx->amount, 2) }}</td>
                <td class="small">{{ \App\Support\PaymentMethods::label($tx->payment_method) }}</td>
                <td class="small">{{ $tx->recorder->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="small text-secondary p-3">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('financeReportChart'), {
  type: 'bar',
  data: {
    labels: @json(collect($report['series'])->pluck('label')),
    datasets: [
      { label: @json(__('finance.reports.income_col')), data: @json(collect($report['series'])->pluck('income')), backgroundColor: 'rgba(22,163,74,.65)', borderRadius: 4 },
      { label: @json(__('finance.reports.expenses_col')), data: @json(collect($report['series'])->pluck('expenses')), backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 4 },
      { label: @json(__('finance.reports.stock_col')), data: @json(collect($report['series'])->pluck('stock')), backgroundColor: 'rgba(217,119,6,.65)', borderRadius: 4 },
      { type: 'line', label: @json(__('finance.reports.profit_col')), data: @json(collect($report['series'])->pluck('profit')), borderColor: '#2563eb', tension: .3, fill: false }
    ]
  },
  options: { scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
