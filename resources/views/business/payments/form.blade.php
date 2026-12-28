@extends('layouts.app')
@php
    $u = auth()->user();
    $currency = $u->business->settings->currency;
    $isEdit = $payment->exists;
    $job = $payment->job ?? null;
@endphp
@section('title', $isEdit ? 'Payment #' . $payment->id : 'Record Payment')
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-cash-coin me-1"></i>{{ $isEdit ? 'Payment details' : 'Record a payment' }}</div>
            <div class="card-body">
                @if ($isEdit)
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                        <span class="badge bg-{{ $payment->statusBadgeClass() }} fs-6">{{ $payment->statusLabel() }}</span>
                        @if ($payment->confirmed_at)<span class="small text-secondary">Confirmed by {{ $payment->confirmer->name ?? '—' }} on {{ $payment->confirmed_at->format('M d, Y H:i') }}</span>@endif
                    </div>
                @endif
                <form method="POST" action="{{ $isEdit ? route('admin.payments.update', $payment) : route('admin.payments.store') }}" id="paymentForm">
                    @csrf
                    @if ($isEdit) @method('PUT') @endif
                    <div class="row g-3">
                        @unless ($isEdit)
                            <div class="col-12">
                                <label class="form-label fw-semibold">Job / Request *</label>
                                <select name="job_id" id="jobSelect" class="form-select" required>
                                    <option value="">Select a job…</option>
                                    @foreach ($jobs as $j)
                                        @php $j->setRelation('payments', $j->payments()->get()); @endphp
                                        <option value="{{ $j->id }}" data-payable="{{ $j->price }}" data-balance="{{ $j->balanceDue() }}" @selected((int) old('job_id', $selectedJobId) === (int) $j->id)>
                                            {{ $j->submission->reference_no ?? 'Job #' . $j->id }} — {{ $j->submission->customer_name ?? '' }} · {{ \Illuminate\Support\Str::limit($j->title, 40) }} (balance {{ number_format($j->balanceDue(), 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div class="col-12"><div class="alert alert-light border small mb-0">Job: <strong>{{ $payment->reference_no ?: 'Payment #' . $payment->id }}</strong>@if ($job) — {{ $job->title }} · Customer: {{ $job->submission->customer_name ?? '—' }}@endif</div></div>
                        @endunless
                        <div class="col-md-6"><label class="form-label fw-semibold">Amount payable ({{ $currency }})</label><input type="number" step="0.01" min="0" name="amount_payable" id="amountPayable" value="{{ old('amount_payable', $payment->amount_payable ?? ($job ? $job->price : '')) }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Amount paid ({{ $currency }}) *</label><input type="number" step="0.01" min="0.01" name="amount_paid" value="{{ old('amount_paid', $payment->amount_paid) }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Payment method *</label>
                            <select name="method" class="form-select">@foreach (\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(old('method', $payment->method ?? 'cash') === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Transaction reference</label><input name="transaction_ref" value="{{ old('transaction_ref', $payment->transaction_ref) }}" class="form-control" placeholder="e.g. M-Pesa code"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Payment date *</label><input type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date ? $payment->payment_date->toDateString() : now()->toDateString()) }}" class="form-control" required></div>
                        <div class="col-12"><label class="form-label fw-semibold">Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes', $payment->notes) }}</textarea></div>
                        @unless ($isEdit)
                            @if ($u->hasPermission('payments.confirm'))
                                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirmNow" @checked(old('confirm'))><label class="form-check-label" for="confirmNow"><strong>Confirm this payment now</strong> (marks it Paid / Partially Paid and updates the job)</label></div></div>
                            @else
                                <div class="col-12"><div class="alert alert-info small mb-0 py-2">The payment will be saved as <strong>Pending</strong>; a staff member with “Confirm payments” permission must confirm it.</div></div>
                            @endif
                        @endunless
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Save changes' : 'Record payment' }}</button>
                        <a href="{{ route('admin.payments.index') }}" class="btn btn-light">Back</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        @if ($isEdit)
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-shield-check me-1"></i>Actions</div>
                <div class="card-body d-grid gap-2">
                    @if ($u->hasPermission('payments.confirm') && ! in_array($payment->status, ['paid', 'refunded'], true))
                        <form method="POST" action="{{ route('admin.payments.confirm', $payment) }}">@csrf<button class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Confirm payment</button></form>
                    @endif
                    @if ($u->hasPermission('payments.record') && $payment->status === 'pending')
                        <form method="POST" action="{{ route('admin.payments.failed', $payment) }}">@csrf<button class="btn btn-outline-warning w-100"><i class="bi bi-x-octagon me-1"></i>Mark as failed</button></form>
                    @endif
                    @if ($u->hasPermission('payments.confirm') && in_array($payment->status, ['paid', 'partially_paid'], true))
                        <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" data-confirm="Mark this payment as refunded?">@csrf<button class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Refund payment</button></form>
                    @endif
                    @if ($u->hasPermission('payments.record') && in_array($payment->status, ['pending', 'failed'], true))
                        <form method="POST" action="{{ route('admin.payments.destroy', $payment) }}" data-confirm="Delete this pending payment?">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100"><i class="bi bi-trash me-1"></i>Delete payment</button></form>
                    @endif
                </div>
            </div>
        @endif
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-info-circle me-1"></i>Payment lifecycle</div>
            <div class="card-body small text-secondary">
                <p class="mb-2"><strong class="text-body">Pending</strong> — recorded but not yet confirmed.</p>
                <p class="mb-2"><strong class="text-body">Partially Paid</strong> — confirmed amount is below the payable amount.</p>
                <p class="mb-2"><strong class="text-body">Paid</strong> — confirmed amount covers the full payable amount. The job payment status becomes Paid and (if applicable) the request moves to Payment Confirmed.</p>
                <p class="mb-2"><strong class="text-body">Failed</strong> — payment did not go through.</p>
                <p class="mb-0"><strong class="text-body">Refunded</strong> — payment was returned; totals recalculate automatically.</p>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var sel = document.getElementById('jobSelect');
  if (!sel) return;
  sel.addEventListener('change', function () {
    var opt = sel.options[sel.selectedIndex];
    var payable = document.getElementById('amountPayable');
    if (opt && payable && opt.getAttribute('data-payable')) {
      payable.value = opt.getAttribute('data-payable');
      var paid = document.querySelector('[name="amount_paid"]');
      if (paid && !paid.value) paid.value = opt.getAttribute('data-balance');
    }
  });
})();
</script>
@endpush
