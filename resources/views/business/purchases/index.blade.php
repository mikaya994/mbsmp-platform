@extends('layouts.app')
@section('title', __('finance.purchases.title'))
@php
    $currency = auth()->user()->business->settings->currency;
    $canManage = auth()->user()->hasPermission('finance.purchases.manage') || auth()->user()->isBusinessAdmin();
    $canApprove = auth()->user()->hasPermission('finance.approve');
@endphp
@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('finance.purchases.title') }}</h1>
        <div class="lead-sm">{{ __('finance.purchases.lead') }}</div>
    </div>
    @if ($canManage)
        <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('finance.purchases.record') }}</a>
    @endif
</div>

<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:180px"><label class="form-label small fw-semibold">{{ __('app.common.reference') }}</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('finance.purchases.search_ph') }}"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.category') }}</label>
            <select name="category_id" class="form-select"><option value="">{{ __('app.common.all_categories') }}</option>
                @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('finance.purchases.payment_status') }}</label>
            <select name="payment_status" class="form-select"><option value="">{{ __('finance.income.all_statuses') }}</option>
                @foreach (['unpaid','partial','paid'] as $ps)<option value="{{ $ps }}" @selected(request('payment_status') === $ps)>{{ __('finance.payment_status.' . $ps) }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.from') }}</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">{{ __('app.common.to') }}</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('app.common.filter') }}</button>
        <a href="{{ route('admin.purchases.index') }}" class="btn btn-light">{{ __('app.common.reset') }}</a>
    </form>
</div></div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">{{ __('finance.purchases.total') }}</div><div class="stat-value">{{ $currency }} {{ number_format((float) ($summary->total_cost ?? 0), 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">{{ __('finance.purchases.paid') }}</div><div class="stat-value text-success">{{ $currency }} {{ number_format((float) ($summary->paid ?? 0), 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">{{ __('finance.purchases.outstanding') }}</div><div class="stat-value text-danger">{{ $currency }} {{ number_format(max(0, (float) ($summary->total_cost ?? 0) - (float) ($summary->paid ?? 0)), 2) }}</div></div></div></div>
</div>

<div class="alert alert-light border small finance-note"><i class="bi bi-info-circle me-1"></i>{{ __('finance.purchases.legacy_note') }}</div>

<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>{{ __('finance.purchases.purchase_date') }}</th>
                <th>{{ __('finance.purchases.product') }}</th>
                <th>{{ __('finance.purchases.quantity') }}</th>
                <th>{{ __('finance.purchases.total_cost') }}</th>
                <th>{{ __('finance.purchases.paid') }}</th>
                <th>{{ __('finance.purchases.supplier') }}</th>
                <th>{{ __('finance.purchases.payment_status') }}</th>
                <th class="table-actions">{{ __('app.common.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($purchases as $purchase)
                <tr class="{{ $purchase->isReversed() ? 'opacity-75' : '' }}">
                    <td class="small text-nowrap">{{ $purchase->purchase_date->format('M d, Y') }}</td>
                    <td>
                        <div class="fw-semibold small">{{ $purchase->product_name }}</div>
                        <div class="small text-secondary">{{ $purchase->category ? $purchase->category->localized('name') : '' }}@if ($purchase->recorder) · {{ $purchase->recorder->name }}@endif</div>
                        @if ($purchase->description)<div class="small text-secondary">{{ \Illuminate\Support\Str::limit($purchase->description, 60) }}</div>@endif
                    </td>
                    <td class="small">{{ rtrim(rtrim(number_format((float) $purchase->quantity, 2), '0'), '.') }} {{ $purchase->unit }}</td>
                    <td class="small fw-semibold">{{ $currency }} {{ number_format((float) $purchase->total_cost, 2) }}<div class="text-secondary fw-normal">@ {{ number_format((float) $purchase->unit_price, 2) }}</div></td>
                    <td class="small">{{ $currency }} {{ number_format((float) $purchase->amount_paid, 2) }}@if ($purchase->balanceDue() > 0)<div class="text-danger">{{ __('finance.purchases.balance') }}: {{ number_format($purchase->balanceDue(), 2) }}</div>@endif</td>
                    <td class="small">{{ $purchase->supplier ?: '—' }}@if ($purchase->receipt_path)<div><a href="{{ route('admin.purchases.receipt', $purchase) }}" target="_blank" class="small"><i class="bi bi-paperclip"></i> {{ __('finance.purchases.current_receipt') }}</a></div>@endif</td>
                    <td class="small">
                        @if ($purchase->isReversed())
                            <span class="badge bg-secondary">{{ $purchase->statusLabel() }}</span>
                        @else
                            <span class="badge {{ $purchase->payment_status === 'paid' ? 'bg-success' : ($purchase->payment_status === 'partial' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $purchase->paymentStatusLabel() }}</span>
                            <div class="text-secondary" style="font-size:.72rem">{{ $purchase->recorder->name ?? '' }} · {{ \App\Support\PaymentMethods::label($purchase->payment_method) }}</div>
                        @endif
                    </td>
                    <td class="table-actions">
                        @if (! $purchase->isReversed() && $canManage)
                            <a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-sm btn-outline-primary" title="{{ __('app.common.edit') }}"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if (! $purchase->isReversed() && $canApprove)
                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reverseModal"
                                    data-action="{{ route('admin.purchases.reverse', $purchase) }}"
                                    data-summary="{{ $purchase->product_name }} — {{ $currency }} {{ number_format((float) $purchase->total_cost, 2) }} ({{ $purchase->purchase_date->format('M d, Y') }})"
                                    title="{{ __('finance.reverse.action') }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-box-seam"></i><h5>{{ __('finance.purchases.no_records') }}</h5></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $purchases->links() }}</div>
@include('partials.reverse-modal')
@endsection
