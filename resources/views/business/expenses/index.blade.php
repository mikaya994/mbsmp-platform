@extends('layouts.app')
@section('title', __('app.layout.expenses'))
@php
    $currency = auth()->user()->business->settings->currency;
    $canManage = auth()->user()->hasPermission('finance.manage');
    $canApprove = auth()->user()->hasPermission('finance.approve');
@endphp
@section('content')
<div class="page-header">
    <div><h1>{{ __('app.layout.expenses') }}</h1><div class="lead-sm">{{ __('finance.purchases.lead') ? __('app.common.description') : '' }}</div></div>
    @if ($canManage)<a href="{{ route('admin.expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('finance.income.record') }} — {{ __('app.layout.expenses') }}</a>@endif
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft mb-3"><div class="card-body">
            <form method="GET" class="filter-bar">
                <div class="flex-grow-1" style="min-width:160px"><label class="form-label small fw-semibold">{{ __('app.common.reference') }}</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('app.common.description') }}"></div>
                <div><label class="form-label small fw-semibold">{{ __('app.common.category') }}</label><select name="category_id" class="form-select"><option value="">{{ __('app.common.all_categories') }}</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->localized('name') }}</option>@endforeach</select></div>
                <div><label class="form-label small fw-semibold">{{ __('app.common.method') }}</label>
                    <select name="method" class="form-select"><option value="">{{ __('app.common.all_methods') }}</option>
                        @foreach (\App\Support\PaymentMethods::LABELS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ \App\Support\PaymentMethods::label($k) }}</option>@endforeach
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">{{ __('app.common.staff') }}</label>
                    <select name="staff_id" class="form-select"><option value="">{{ __('app.common.all_staff') }}</option>
                        @foreach ($staff as $st)<option value="{{ $st->id }}" @selected((string) request('staff_id') === (string) $st->id)>{{ $st->name }}</option>@endforeach
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">{{ __('app.common.from') }}</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div><label class="form-label small fw-semibold">{{ __('app.common.to') }}</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('app.common.filter') }}</button>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-light">{{ __('app.common.reset') }}</a>
            </form>
        </div></div>
        <div class="card shadow-soft mb-3"><div class="card-body d-flex justify-content-between align-items-center">
            <span class="text-secondary">{{ __('finance.income.total') }}</span>
            <strong class="fs-5">{{ $currency }} {{ number_format($total, 2) }}</strong>
        </div></div>
        <div class="card shadow-soft">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>{{ __('app.common.date') }}</th><th>{{ __('app.common.description') }}</th><th>{{ __('app.common.category') }}</th><th>{{ __('app.common.method') }}</th><th>{{ __('app.common.amount') }}</th><th>{{ __('app.common.status') }}</th><th class="table-actions">{{ __('app.common.actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($expenses as $expense)
                        <tr class="{{ $expense->isReversed() ? 'opacity-75' : '' }}">
                            <td class="small text-nowrap">{{ $expense->expense_date->format('M d, Y') }}@if ($expense->expense_time)<div class="text-secondary">{{ \Illuminate\Support\Str::limit($expense->expense_time, 5, '') }}</div>@endif</td>
                            <td><div class="fw-semibold small">{{ $expense->title }}</div>@if ($expense->description)<div class="small text-secondary">{{ \Illuminate\Support\Str::limit($expense->description, 60) }}</div>@endif
                                <div class="small text-secondary">{{ $expense->recorder->name ?? '—' }}@if ($expense->supplier) · {{ $expense->supplier }}@endif @if ($expense->attachment_path) · <a href="{{ route('admin.expenses.attachment', $expense) }}" target="_blank"><i class="bi bi-paperclip"></i></a>@endif</div>
                            </td>
                            <td class="small">{{ $expense->category ? $expense->category->localized('name') : __('finance.reports.uncategorized') }}</td>
                            <td class="small">{{ \App\Support\PaymentMethods::label($expense->payment_method) }}</td>
                            <td class="small fw-semibold {{ $expense->isReversed() ? 'text-decoration-line-through text-secondary' : '' }}">{{ $currency }} {{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="small">
                                @if ($expense->isReversed())
                                    <span class="badge bg-secondary">{{ $expense->statusLabel() }}</span>
                                    <div class="text-secondary" style="font-size:.72rem">{{ optional($expense->reverser)->name }}@if ($expense->reversal_reason) · {{ $expense->reversal_reason }}@endif</div>
                                @else
                                    <span class="badge bg-success">{{ $expense->statusLabel() }}</span>
                                @endif
                            </td>
                            <td class="table-actions">
                                @if (! $expense->isReversed() && $canManage)
                                    <a href="{{ route('admin.expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary" title="{{ __('app.common.edit') }}"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if (! $expense->isReversed() && $canApprove)
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reverseModal"
                                            data-action="{{ route('admin.expenses.reverse', $expense) }}"
                                            data-summary="{{ $expense->title }} — {{ $currency }} {{ number_format((float) $expense->amount, 2) }} ({{ $expense->expense_date->format('M d, Y') }})"
                                            title="{{ __('finance.reverse.action') }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-receipt"></i><h5>{{ __('finance.reports.no_data') }}</h5></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $expenses->links() }}</div>
    </div>
    <div class="col-xl-4">
        <div class="card shadow-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tags me-1"></i>{{ __('app.common.category') }}</span>
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.expense-categories.defaults') }}" class="m-0">@csrf<button class="btn btn-sm btn-outline-secondary" title="{{ __('finance.flash.defaults_seeded', ['count' => 0]) }}"><i class="bi bi-magic"></i></button></form>
                @endif
            </div>
            <div class="card-body">
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.expense-categories.store') }}" class="mb-3">
                        @csrf
                        <input name="name" class="form-control form-control-sm mb-1" placeholder="{{ __('app.common.category') }} *" required maxlength="100">
                        <input name="name_sw" class="form-control form-control-sm mb-1" placeholder="Kategoria (Kiswahili)" maxlength="100">
                        <div class="d-flex gap-2">
                            <input name="description" class="form-control form-control-sm" placeholder="{{ __('app.common.description') }}" maxlength="255">
                            <button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> {{ __('app.common.save') }}</button>
                        </div>
                    </form>
                @endif
                <ul class="list-group list-group-flush">
                    @forelse ($categories as $cat)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div><span class="fw-semibold small">{{ $cat->localized('name') }}</span>@unless ($cat->is_active) <span class="badge bg-secondary">{{ __('app.layout.status_expired') ?? '' }}</span>@endunless @if ($cat->description)<div class="small text-secondary">{{ $cat->localized('description') }}</div>@endif</div>
                            @if ($canManage)
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#ecModal" data-action="{{ route('admin.expense-categories.update', $cat) }}" data-name="{{ $cat->name }}" data-name-sw="{{ $cat->name_sw }}" data-description="{{ $cat->description }}" data-description-sw="{{ $cat->description_sw }}" data-active="{{ $cat->is_active ? '1' : '0' }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('admin.expense-categories.destroy', $cat) }}" data-confirm="Delete category? Existing expenses keep their history.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item px-0 small text-secondary">{{ __('finance.reports.no_data') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ecModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" id="ecForm">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">{{ __('app.common.edit') }} — {{ __('app.common.category') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Name (English)</label><input name="name" id="ecName" class="form-control" required maxlength="100"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Jina (Kiswahili)</label><input name="name_sw" id="ecNameSw" class="form-control" maxlength="100"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description (English)</label><input name="description" id="ecDesc" class="form-control" maxlength="255"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Maelezo (Kiswahili)</label><input name="description_sw" id="ecDescSw" class="form-control" maxlength="255"></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ecActive"><label class="form-check-label" for="ecActive">{{ __('finance.txn.posted') }}</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('app.common.cancel') }}</button><button class="btn btn-primary">{{ __('app.common.save') }}</button></div>
        </form>
    </div></div>
</div>
@include('partials.reverse-modal')
@endsection
@push('scripts')
<script>
(function () {
  var modal = document.getElementById('ecModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', function (e) {
    var btn = e.relatedTarget || {};
    document.getElementById('ecForm').action = btn.getAttribute('data-action') || '';
    document.getElementById('ecName').value = btn.getAttribute('data-name') || '';
    document.getElementById('ecNameSw').value = btn.getAttribute('data-name-sw') || '';
    document.getElementById('ecDesc').value = btn.getAttribute('data-description') || '';
    document.getElementById('ecDescSw').value = btn.getAttribute('data-description-sw') || '';
    document.getElementById('ecActive').checked = btn.getAttribute('data-active') === '1';
  });
})();
</script>
@endpush
