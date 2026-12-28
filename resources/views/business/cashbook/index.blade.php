@extends('layouts.app')
@section('title', __('finance.cashbook.title'))
@php
    $currency = auth()->user()->business->settings->currency;
    $canApprove = auth()->user()->hasPermission('finance.approve');
    $canRecordIncome = auth()->user()->hasPermission('finance.income.record');
    $canManageExpense = auth()->user()->hasPermission('finance.manage');
    $canManagePurchase = auth()->user()->hasPermission('finance.purchases.manage');
@endphp
@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('finance.cashbook.title') }}</h1>
        <div class="lead-sm">{{ __('finance.cashbook.lead') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if ($canRecordIncome)<a href="{{ route('admin.income.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('finance.income.record') }}</a>@endif
        @if ($canManageExpense)<a href="{{ route('admin.expenses.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('app.layout.expenses') }}</a>@endif
        @if ($canManagePurchase)<a href="{{ route('admin.purchases.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('finance.purchases.record') }}</a>@endif
    </div>
</div>

<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">{{ __('finance.cashbook.date') }}</label><input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.service') }}</label>
            <select name="service_id" class="form-select"><option value="">{{ __('app.common.all_services') }}</option>
                @foreach ($services as $svc)<option value="{{ $svc->id }}" @selected((string) $filters['service_id'] === (string) $svc->id)>{{ $svc->localized('name') }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.category') }}</label>
            <select name="category_id" class="form-select"><option value="">{{ __('app.common.all_categories') }}</option>
                @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.method') }}</label>
            <select name="method" class="form-select"><option value="">{{ __('app.common.all_methods') }}</option>
                @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)<option value="{{ $k }}" @selected($filters['method'] === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.staff') }}</label>
            <select name="staff_id" class="form-select"><option value="">{{ __('app.common.all_staff') }}</option>
                @foreach ($staff as $st)<option value="{{ $st->id }}" @selected((string) $filters['staff_id'] === (string) $st->id)>{{ $st->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('app.common.filter') }}</button>
        <a href="{{ route('admin.cashbook.index') }}" class="btn btn-light">{{ __('app.common.reset') }}</a>
    </form>
    <div class="small text-secondary mt-2">{{ __('finance.cashbook.filter_note') }} {{ __('finance.cashbook.service_expense_note') }}</div>
</div></div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-2"><div class="card cashbook-metric shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.opening') }}</div>
        <div class="fw-bold fs-6">{{ $currency }} {{ number_format($book['opening'], 2) }}</div>
        <div class="small text-secondary">{{ $openingEntry ? __('finance.cashbook.current_opening') : __('finance.cashbook.no_opening') }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card cashbook-metric is-income shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.income') }}</div>
        <div class="fw-bold fs-6 text-success">{{ $currency }} {{ number_format($book['income'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card cashbook-metric is-expense shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.expenses') }}</div>
        <div class="fw-bold fs-6 text-danger">{{ $currency }} {{ number_format($book['expenses'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card cashbook-metric is-stock shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.stock_paid') }}</div>
        <div class="fw-bold fs-6 text-warning-emphasis">{{ $currency }} {{ number_format($book['stock_paid'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card cashbook-metric is-closing shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.net') }}</div>
        <div class="fw-bold fs-6 {{ $book['net'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format($book['net'], 2) }}</div>
    </div></div></div>
    <div class="col-6 col-lg-2"><div class="card cashbook-metric is-closing shadow-soft h-100"><div class="card-body">
        <div class="stat-label small text-secondary">{{ __('finance.cashbook.closing') }}</div>
        <div class="fw-bold fs-6">{{ $currency }} {{ number_format($book['closing'], 2) }}</div>
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card shadow-soft h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label small text-secondary">{{ __('finance.cashbook.outstanding') }}</div>
                    <div class="fw-bold fs-5 text-danger">{{ $currency }} {{ number_format($book['outstanding'], 2) }}</div>
                    <div class="small text-secondary">{{ __('finance.cashbook.outstanding_hint') }}</div>
                </div>
                <i class="bi bi-hourglass-split fs-4 text-secondary"></i>
            </div>
            <hr>
            <div class="small text-secondary">{{ __('finance.cashbook.formula') }}</div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-soft h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold small"><i class="bi bi-graph-up me-1"></i>{{ __('finance.cashbook.trend') }}</span>
            </div>
            <canvas id="cashbookChart" height="90"></canvas>
        </div></div>
    </div>
</div>

@if ($canApprove)
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="POST" action="{{ route('admin.cashbook.opening') }}" class="row g-2 align-items-end">
        @csrf
        <input type="hidden" name="opening_date" value="{{ $date->toDateString() }}">
        <div class="col-md-3"><label class="form-label small fw-semibold">{{ __('finance.cashbook.set_opening') }} — {{ $date->format('M d, Y') }}</label>
            <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ old('opening_balance', $openingEntry ? $openingEntry->opening_balance : '') }}" required>
        </div>
        <div class="col-md-5"><label class="form-label small fw-semibold">{{ __('finance.cashbook.note') }}</label>
            <input name="note" class="form-control" maxlength="255" value="{{ old('note', $openingEntry->note ?? '') }}" placeholder="{{ __('finance.cashbook.note_ph') }}">
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>{{ __('app.common.save') }}</button></div>
        <div class="col-md-2 small text-secondary">{{ __('finance.cashbook.openings') }}: {{ $openings->count() }}</div>
    </form>
</div></div>
@endif

<div class="card shadow-soft mb-3">
    <div class="card-header"><i class="bi bi-list-ul me-1"></i>{{ __('finance.cashbook.day_transactions') }} — {{ $date->format('l, M d, Y') }}</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>{{ __('app.common.date') }}</th>
                <th>{{ __('app.common.description') }}</th>
                <th>{{ __('app.common.category') }} / {{ __('app.common.service') }}</th>
                <th>{{ __('app.common.method') }}</th>
                <th class="text-end">{{ __('finance.cashbook.net') }}</th>
                <th>{{ __('app.common.recorded_by') }}</th>
            </tr></thead>
            <tbody>
            @php $any = false; @endphp
            @foreach ($incomes as $tx)
                @php $any = true; @endphp
                <tr>
                    <td class="small text-nowrap">{{ $tx->transaction_at->format('H:i') }}</td>
                    <td class="small"><span class="badge bg-success-subtle text-success me-1">{{ __('finance.nav.income') }}</span>{{ $tx->description ?: ($tx->reference ?: '—') }}</td>
                    <td class="small">{{ $tx->service ? $tx->service->localized('name') : $tx->service_name }}</td>
                    <td class="small">{{ \App\Support\PaymentMethods::label($tx->payment_method) }}</td>
                    <td class="small text-end text-success fw-semibold">+ {{ number_format((float) $tx->amount, 2) }}</td>
                    <td class="small">{{ $tx->recorder->name ?? '—' }}</td>
                </tr>
            @endforeach
            @foreach ($expenses as $expense)
                @php $any = true; @endphp
                <tr>
                    <td class="small text-nowrap">{{ $expense->expense_time ? \Illuminate\Support\Str::limit($expense->expense_time, 5, '') : '—' }}</td>
                    <td class="small"><span class="badge bg-danger-subtle text-danger me-1">{{ __('app.layout.expenses') }}</span>{{ $expense->title }}</td>
                    <td class="small">{{ $expense->category ? $expense->category->localized('name') : __('finance.reports.uncategorized') }}</td>
                    <td class="small">{{ \App\Support\PaymentMethods::label($expense->payment_method) }}</td>
                    <td class="small text-end text-danger fw-semibold">− {{ number_format((float) $expense->amount, 2) }}</td>
                    <td class="small">{{ $expense->recorder->name ?? '—' }}</td>
                </tr>
            @endforeach
            @foreach ($purchases as $purchase)
                @if ((float) $purchase->amount_paid > 0)
                    @php $any = true; @endphp
                    <tr>
                        <td class="small text-nowrap">—</td>
                        <td class="small"><span class="badge bg-warning-subtle text-warning-emphasis me-1">{{ __('finance.nav.purchases') }}</span>{{ $purchase->product_name }}@if ($purchase->supplier) · {{ $purchase->supplier }}@endif</td>
                        <td class="small">{{ $purchase->category ? $purchase->category->localized('name') : '—' }}</td>
                        <td class="small">{{ \App\Support\PaymentMethods::label($purchase->payment_method) }}</td>
                        <td class="small text-end text-danger fw-semibold">− {{ number_format((float) $purchase->amount_paid, 2) }}</td>
                        <td class="small">{{ $purchase->recorder->name ?? '—' }}</td>
                    </tr>
                @endif
            @endforeach
            @unless ($any)
                <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-journal-x"></i><h5>{{ __('finance.cashbook.no_transactions') }}</h5></div></td></tr>
            @endunless
            </tbody>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('cashbookChart'), {
  type: 'bar',
  data: {
    labels: @json(collect($series)->pluck('label')),
    datasets: [
      { label: @json(__('finance.cashbook.income')), data: @json(collect($series)->pluck('income')), backgroundColor: 'rgba(22,163,74,.65)', borderRadius: 4 },
      { label: @json(__('finance.cashbook.spent')), data: @json(collect($series)->pluck('expenses')), backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 4 },
      { type: 'line', label: @json(__('finance.cashbook.closing')), data: @json(collect($series)->pluck('closing')), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.1)', tension: .3, fill: false }
    ]
  },
  options: { scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
