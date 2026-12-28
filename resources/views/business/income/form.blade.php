@extends('layouts.app')
@section('title', $income->exists ? __('finance.income.edit') : __('finance.income.record'))
@php $currency = auth()->user()->business->settings->currency; @endphp
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-soft">
        <div class="card-header"><i class="bi bi-cash-stack me-1"></i>{{ $income->exists ? __('finance.income.edit') : __('finance.income.new') }}</div>
        <div class="card-body">
            @if ($services->isEmpty())
                <div class="alert alert-info">{{ __('finance.income.no_services') }}</div>
            @endif
            <form method="POST" action="{{ $income->exists ? route('admin.income.update', $income) : route('admin.income.store') }}">
                @csrf
                @if ($income->exists) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold" for="service_id">{{ __('finance.income.service') }} *</label>
                        <select name="service_id" id="service_id" class="form-select @error('service_id') is-invalid @enderror" required>
                            <option value="">{{ __('finance.income.select_service') }}</option>
                            @foreach ($services as $svc)
                                <option value="{{ $svc->id }}" @selected((string) old('service_id', $income->service_id) === (string) $svc->id)>{{ $svc->localized('name') }}</option>
                            @endforeach
                        </select>
                        @error('service_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="amount">{{ __('finance.income.amount') }} ({{ $currency }}) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="amount" value="{{ old('amount', $income->amount) }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="transaction_at">{{ __('finance.income.received_at') }} *</label>
                        <input type="datetime-local" name="transaction_at" id="transaction_at" value="{{ old('transaction_at', $income->transaction_at ? $income->transaction_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" class="form-control @error('transaction_at') is-invalid @enderror" required>
                        @error('transaction_at')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="payment_method">{{ __('app.common.method') }} *</label>
                        <select name="payment_method" id="payment_method" class="form-select" required>
                            @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)
                                <option value="{{ $k }}" @selected(old('payment_method', $income->payment_method ?? 'cash') === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="reference">{{ __('finance.income.reference') }}</label>
                        <input name="reference" id="reference" value="{{ old('reference', $income->reference) }}" class="form-control" maxlength="120" placeholder="{{ __('finance.income.reference_ph') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="description">{{ __('finance.income.description') }}</label>
                        <textarea name="description" id="description" class="form-control" rows="2" maxlength="1000" placeholder="{{ __('finance.income.description_ph') }}">{{ old('description', $income->description) }}</textarea>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary" @disabled($services->isEmpty())><i class="bi bi-check2 me-1"></i>{{ $income->exists ? __('finance.income.update') : __('finance.income.save') }}</button>
                    <a href="{{ route('admin.income.index') }}" class="btn btn-light">{{ __('app.common.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
@endsection
