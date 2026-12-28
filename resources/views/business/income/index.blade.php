@extends('layouts.app')
@section('title', __('finance.income.title'))
@php
    $currency = auth()->user()->business->settings->currency;
    $canRecord = auth()->user()->hasPermission('finance.income.record');
    $canEdit = auth()->user()->hasPermission('finance.income.manage');
    $canApprove = auth()->user()->hasPermission('finance.approve');
@endphp
@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('finance.income.title') }}</h1>
        <div class="lead-sm">{{ __('finance.income.lead') }}</div>
    </div>
    @if ($canRecord)
        <a href="{{ route('admin.income.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('finance.income.record') }}</a>
    @endif
</div>

<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div><label class="form-label small fw-semibold">{{ __('app.common.from') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.to') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.service') }}</label>
            <select name="service_id" class="form-select">
                <option value="">{{ __('app.common.all_services') }}</option>
                @foreach ($services as $svc)
                    <option value="{{ $svc->id }}" @selected((string) $filters['service_id'] === (string) $svc->id)>{{ $svc->localized('name') }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.method') }}</label>
            <select name="method" class="form-select">
                <option value="">{{ __('app.common.all_methods') }}</option>
                @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)
                    <option value="{{ $k }}" @selected($filters['method'] === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.staff') }}</label>
            <select name="staff_id" class="form-select">
                <option value="">{{ __('app.common.all_staff') }}</option>
                @foreach ($staff as $st)
                    <option value="{{ $st->id }}" @selected((string) $filters['staff_id'] === (string) $st->id)>{{ $st->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.status') }}</label>
            <select name="status" class="form-select">
                <option value="">{{ __('finance.income.all_statuses') }}</option>
                <option value="posted" @selected(request('status') === 'posted')>{{ __('finance.txn.posted') }}</option>
                <option value="reversed" @selected(request('status') === 'reversed')>{{ __('finance.txn.reversed') }}</option>
            </select>
        </div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('app.common.filter') }}</button>
        <a href="{{ route('admin.income.index') }}" class="btn btn-light">{{ __('app.common.reset') }}</a>
    </form>
</div></div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body">
        <div class="stat-label">{{ __('finance.income.total') }}</div>
        <div class="stat-value">{{ $currency }} {{ number_format($total, 2) }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body">
        <div class="stat-label">{{ __('finance.income.reversed_total') }}</div>
        <div class="stat-value text-secondary">{{ $currency }} {{ number_format($reversedTotal, 2) }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card shadow-soft"><div class="card-body">
        <div class="stat-label small text-secondary mb-2">{{ __('finance.reports.by_method') }}</div>
        @forelse ($byMethod as $m => $totalByMethod)
            <div class="d-flex justify-content-between small"><span>{{ \App\Support\PaymentMethods::label($m) }}</span><strong>{{ $currency }} {{ number_format($totalByMethod, 2) }}</strong></div>
        @empty
            <div class="small text-secondary">{{ __('finance.income.no_records') }}</div>
        @endforelse
    </div></div></div>
</div>

<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>{{ __('finance.income.received_at') }}</th>
                <th>{{ __('app.common.service') }}</th>
                <th>{{ __('app.common.amount') }}</th>
                <th>{{ __('app.common.method') }}</th>
                <th>{{ __('app.common.reference') }}</th>
                <th>{{ __('app.common.recorded_by') }}</th>
                <th>{{ __('app.common.status') }}</th>
                <th class="table-actions">{{ __('app.common.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($transactions as $tx)
                <tr class="{{ $tx->isReversed() ? 'opacity-75' : '' }}">
                    <td class="small text-nowrap">{{ $tx->transaction_at->format('M d, Y H:i') }}</td>
                    <td class="small fw-semibold">{{ $tx->service ? $tx->service->localized('name') : ($tx->service_name ?: '—') }}</td>
                    <td class="small fw-semibold {{ $tx->isReversed() ? 'text-decoration-line-through text-secondary' : '' }}">{{ $currency }} {{ number_format((float) $tx->amount, 2) }}</td>
                    <td class="small">{{ \App\Support\PaymentMethods::label($tx->payment_method) }}</td>
                    <td class="small">{{ $tx->reference ?: '—' }}</td>
                    <td class="small">{{ $tx->recorder->name ?? '—' }}@if ($tx->description)<div class="text-secondary">{{ \Illuminate\Support\Str::limit($tx->description, 50) }}</div>@endif</td>
                    <td class="small">
                        @if ($tx->isReversed())
                            <span class="badge bg-secondary">{{ $tx->statusLabel() }}</span>
                            <div class="text-secondary" style="font-size:.72rem">{{ optional($tx->reverser)->name }} · {{ optional($tx->reversed_at)->format('M d, Y H:i') }}@if ($tx->reversal_reason) · {{ $tx->reversal_reason }}@endif</div>
                        @else
                            <span class="badge bg-success">{{ $tx->statusLabel() }}</span>
                        @endif
                    </td>
                    <td class="table-actions">
                        @if (! $tx->isReversed() && $canEdit)
                            <a href="{{ route('admin.income.edit', $tx) }}" class="btn btn-sm btn-outline-primary" title="{{ __('app.common.edit') }}"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if (! $tx->isReversed() && $canApprove)
                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reverseModal"
                                    data-action="{{ route('admin.income.reverse', $tx) }}"
                                    data-summary="{{ $tx->service ? $tx->service->localized('name') : $tx->service_name }} — {{ $currency }} {{ number_format((float) $tx->amount, 2) }} ({{ $tx->transaction_at->format('M d, Y H:i') }})"
                                    title="{{ __('finance.reverse.action') }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-cash-stack"></i><h5>{{ __('finance.income.no_records') }}</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@include('partials.reverse-modal')
@endsection
