@extends('layouts.app')
@section('title', 'Payments')
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="page-header">
    <div><h1>Payments</h1><div class="lead-sm">Manual payment recording — mobile money and card gateways can be connected later.</div></div>
    @if (auth()->user()->hasPermission('payments.record'))<a href="{{ route('admin.payments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Record Payment</a>@endif
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:180px"><label class="form-label small fw-semibold">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Reference or transaction ref"></div>
        <div><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="">All statuses</option>@foreach (\App\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="form-label small fw-semibold">Method</label><select name="method" class="form-select"><option value="">All methods</option>@foreach (\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="form-label small fw-semibold">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div><label class="form-label small fw-semibold">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('admin.payments.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Payments in filter</div><div class="stat-value">{{ $totals['count'] }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Total payable</div><div class="stat-value">{{ $currency }} {{ number_format($totals['payable'], 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card shadow-soft"><div class="card-body"><div class="stat-label">Total received (confirmed)</div><div class="stat-value text-success">{{ $currency }} {{ number_format($totals['paid'], 2) }}</div></div></div></div>
</div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date</th><th>Reference</th><th>Customer</th><th>Payable</th><th>Paid</th><th>Method</th><th>Status</th><th>Recorded by</th><th></th></tr></thead>
            <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td class="small text-nowrap">{{ $payment->payment_date->format('M d, Y') }}</td>
                    <td class="fw-semibold small">{{ $payment->reference_no ?? '—' }}@if ($payment->transaction_ref)<div class="small text-secondary">{{ $payment->transaction_ref }}</div>@endif</td>
                    <td class="small">{{ $payment->job && $payment->job->submission ? $payment->job->submission->customer_name : '—' }}</td>
                    <td class="small">{{ $currency }} {{ number_format((float) $payment->amount_payable, 2) }}</td>
                    <td class="small fw-semibold">{{ $currency }} {{ number_format((float) $payment->amount_paid, 2) }}</td>
                    <td class="small">{{ ucwords(str_replace('_', ' ', $payment->method)) }}</td>
                    <td><span class="badge bg-{{ $payment->statusBadgeClass() }}">{{ $payment->statusLabel() }}</span></td>
                    <td class="small">{{ $payment->recorder->name ?? '—' }}</td>
                    <td class="table-actions"><a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-cash-coin"></i><h5>No payments found</h5><p class="mb-0">Record manual payments from customer requests or jobs.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
