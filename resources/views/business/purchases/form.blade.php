@extends('layouts.app')
@section('title', $purchase->exists ? __('finance.purchases.edit') : __('finance.purchases.record'))
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-box-seam me-1"></i>{{ $purchase->exists ? __('finance.purchases.edit') : __('finance.purchases.new') }}</div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" action="{{ $purchase->exists ? route('admin.purchases.update', $purchase) : route('admin.purchases.store') }}">
                @csrf
                @if ($purchase->exists) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold" for="product_name">{{ __('finance.purchases.product') }} *</label>
                        <input name="product_name" id="product_name" value="{{ old('product_name', $purchase->product_name) }}" class="form-control @error('product_name') is-invalid @enderror" maxlength="150" required placeholder="{{ __('finance.purchases.product_ph') }}">
                        @error('product_name')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="expense_category_id">{{ __('finance.purchases.category') }}</label>
                        <select name="expense_category_id" id="expense_category_id" class="form-select">
                            <option value="">—</option>
                            @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('expense_category_id', $purchase->expense_category_id) === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="quantity">{{ __('finance.purchases.quantity') }} *</label>
                        <input type="number" step="0.01" min="0.01" name="quantity" id="quantity" value="{{ old('quantity', $purchase->quantity ?? 1) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="unit">{{ __('finance.purchases.unit') }}</label>
                        <input name="unit" id="unit" value="{{ old('unit', $purchase->unit) }}" class="form-control" maxlength="30" placeholder="{{ __('finance.purchases.unit_ph') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="unit_price">{{ __('finance.purchases.unit_price') }} ({{ $currency }}) *</label>
                        <input type="number" step="0.01" min="0" name="unit_price" id="unit_price" value="{{ old('unit_price', $purchase->unit_price) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">{{ __('finance.purchases.total_cost') }}</label>
                        <input type="text" id="total_cost_preview" class="form-control bg-light" value="{{ $currency }} 0.00" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="purchase_date">{{ __('finance.purchases.purchase_date') }} *</label>
                        <input type="date" name="purchase_date" id="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date ? $purchase->purchase_date->toDateString() : now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="supplier">{{ __('finance.purchases.supplier') }}</label>
                        <input name="supplier" id="supplier" value="{{ old('supplier', $purchase->supplier) }}" class="form-control" maxlength="150" placeholder="{{ __('finance.purchases.supplier_ph') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="reference">{{ __('app.common.reference') }}</label>
                        <input name="reference" id="reference" value="{{ old('reference', $purchase->reference) }}" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="payment_status">{{ __('finance.purchases.payment_status') }} *</label>
                        <select name="payment_status" id="payment_status" class="form-select">
                            @foreach (['unpaid','partial','paid'] as $ps)
                                <option value="{{ $ps }}" @selected(old('payment_status', $purchase->payment_status ?? 'unpaid') === $ps)>{{ __('finance.payment_status.' . $ps) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="amount_paid">{{ __('finance.purchases.amount_paid') }} ({{ $currency }})</label>
                        <input type="number" step="0.01" min="0" name="amount_paid" id="amount_paid" value="{{ old('amount_paid', $purchase->amount_paid ?? 0) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="payment_method">{{ __('finance.purchases.payment_method') }}</label>
                        <select name="payment_method" id="payment_method" class="form-select">
                            <option value="">—</option>
                            @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)
                                <option value="{{ $k }}" @selected(old('payment_method', $purchase->payment_method) === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="description">{{ __('finance.purchases.description') }}</label>
                        <textarea name="description" id="description" class="form-control" rows="2" maxlength="1000">{{ old('description', $purchase->description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="receipt">{{ __('finance.purchases.receipt') }}</label>
                        <input type="file" name="receipt" id="receipt" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        @if ($purchase->exists && $purchase->receipt_path)
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <a href="{{ route('admin.purchases.receipt', $purchase) }}" target="_blank" class="small"><i class="bi bi-paperclip"></i> {{ __('finance.purchases.current_receipt') }}</a>
                                <label class="form-check-label small text-danger"><input type="checkbox" name="remove_receipt" value="1" class="form-check-input me-1" {{ old('remove_receipt') ? 'checked' : '' }}>{{ __('finance.purchases.remove_receipt') }}</label>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $purchase->exists ? __('finance.purchases.update') : __('finance.purchases.save') }}</button>
                    <a href="{{ route('admin.purchases.index') }}" class="btn btn-light">{{ __('app.common.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
(function () {
  var qty = document.getElementById('quantity'), price = document.getElementById('unit_price'), out = document.getElementById('total_cost_preview');
  if (!qty || !price || !out) return;
  function refresh() {
    var total = (parseFloat(qty.value) || 0) * (parseFloat(price.value) || 0);
    out.value = @json($currency) + ' ' + total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  qty.addEventListener('input', refresh); price.addEventListener('input', refresh); refresh();
})();
</script>
@endpush
