@extends('layouts.app')
@section('title', $expense->exists ? __('app.common.edit') . ' — ' . __('app.layout.expenses') : __('finance.income.record') . ' — ' . __('app.layout.expenses'))
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-receipt me-1"></i>{{ $expense->exists ? __('app.common.edit') : __('finance.income.record') }} — {{ __('app.layout.expenses') }}</div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" action="{{ $expense->exists ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}">
                @csrf
                @if ($expense->exists) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label fw-semibold">{{ __('app.common.description') }} *</label><input name="title" value="{{ old('title', $expense->title) }}" class="form-control" maxlength="150" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('app.common.amount') }} ({{ $currency }}) *</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $expense->amount) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('app.common.category') }}</label>
                        <select name="expense_category_id" class="form-select"><option value="">— {{ __('finance.reports.uncategorized') }} —</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('finance.purchases.purchase_date') }} *</label><input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->toDateString() : now()->toDateString()) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('finance.income.received_at') }}</label><input type="time" name="expense_time" value="{{ old('expense_time', $expense->expense_time ? \Illuminate\Support\Str::limit($expense->expense_time, 5, '') : '') }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('app.common.method') }}</label>
                        <select name="payment_method" class="form-select">@foreach (\App\Support\PaymentMethods::allKeys() as $k)<option value="{{ $k }}" @selected(old('payment_method', $expense->payment_method ?? 'cash') === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('finance.purchases.supplier') }}</label><input name="supplier" value="{{ old('supplier', $expense->supplier) }}" class="form-control" maxlength="150" placeholder="{{ __('finance.purchases.supplier_ph') }}"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">{{ __('app.common.reference') }}</label><input name="reference" value="{{ old('reference', $expense->reference) }}" class="form-control" maxlength="120"></div>
                    <div class="col-12"><label class="form-label fw-semibold">{{ __('app.common.description') }}</label><textarea name="description" class="form-control" rows="2" maxlength="1000">{{ old('description', $expense->description) }}</textarea></div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="attachment">{{ __('finance.purchases.receipt') }} ({{ __('app.common.optional') }})</label>
                        <input type="file" name="attachment" id="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        @if ($expense->exists && $expense->attachment_path)
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <a href="{{ route('admin.expenses.attachment', $expense) }}" target="_blank" class="small"><i class="bi bi-paperclip"></i> {{ __('finance.purchases.current_receipt') }}</a>
                                <label class="form-check-label small text-danger"><input type="checkbox" name="remove_attachment" value="1" class="form-check-input me-1" {{ old('remove_attachment') ? 'checked' : '' }}>{{ __('finance.purchases.remove_receipt') }}</label>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ __('app.common.save') }}</button>
                    <a href="{{ route('admin.expenses.index') }}" class="btn btn-light">{{ __('app.common.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
@endsection
