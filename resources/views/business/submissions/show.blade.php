@extends('layouts.app')
@php
    $u = auth()->user();
    $job = $submission->job;
    $settings = $u->business->settings;
    $currency = $settings->currency;
@endphp
@section('title', 'Request ' . $submission->reference_no)
@section('content')
<div class="page-header">
    <div>
        <h1>{{ $submission->reference_no }}
            <span class="badge bg-{{ $submission->statusBadgeClass() }} align-middle">{{ $submission->statusLabel() }}</span>
        </h1>
        <div class="lead-sm">{{ $submission->form_title }} · submitted {{ $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : '—' }}</div>
    </div>
    <div class="d-flex gap-2">
        @if ($u->hasPermission('jobs.view'))<a href="{{ route('admin.jobs.show', $job) }}" class="btn btn-outline-primary"><i class="bi bi-kanban me-1"></i>Open job view</a>@endif
        <a href="{{ route('admin.submissions.index') }}" class="btn btn-light">Back to requests</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-person me-1"></i>Customer</div>
            <div class="card-body">
                <div class="row g-3 small">
                    <div class="col-md-4"><span class="text-secondary d-block">Name</span><strong>{{ $submission->customer_name }}</strong></div>
                    <div class="col-md-4"><span class="text-secondary d-block">Phone</span><strong>{{ $submission->customer_phone }}</strong></div>
                    <div class="col-md-4"><span class="text-secondary d-block">Email</span><strong>{{ $submission->customer_email ?: '—' }}</strong></div>
                </div>
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-ui-checks me-1"></i>Submitted answers</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width:32%">Question</th><th>Answer</th></tr></thead>
                    <tbody>
                    @forelse ($submission->answers as $answer)
                        <tr>
                            <td class="small fw-semibold">{{ $answer->field_label }}</td>
                            <td class="small">
                                @if ($answer->file_path)
                                    @if ($answer->value === 'Signed')
                                        <span class="badge bg-success">Signed</span>
                                    @else
                                        <span class="text-secondary">{{ $answer->value ?: 'File uploaded' }}</span>
                                    @endif
                                @elseif (\Illuminate\Support\Str::startsWith((string) $answer->value, '['))
                                    {{ implode(', ', json_decode($answer->value, true) ?: []) }}
                                @else
                                    {!! nl2br(e($answer->value ?: '—')) !!}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-secondary small">No answers stored.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-paperclip me-1"></i>Submitted documents</div>
            <div class="list-group list-group-flush">
                @forelse ($submission->attachments as $att)
                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi {{ $att->type === 'signature' ? 'bi-vector-pen' : ($att->type === 'completed_work' ? 'bi-file-earmark-check text-success' : 'bi-file-earmark-text') }} fs-5"></i>
                            <div><div class="small fw-semibold">{{ $att->original_name }}</div><div class="small text-secondary">{{ ucwords(str_replace('_', ' ', $att->type)) }} · {{ number_format($att->size / 1024, 1) }} KB · {{ $att->created_at->format('M d, Y H:i') }}</div></div>
                        </div>
                        <a href="{{ route('admin.submissions.attachment', [$submission, $att]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Download</a>
                    </div>
                @empty
                    <div class="list-group-item small text-secondary">No files uploaded by the customer.</div>
                @endforelse
            </div>
        </div>

        @if ($u->hasPermission('requests.process'))
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i>Process request</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.submissions.status', $submission) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-4"><label class="form-label small fw-semibold">Update status</label>
                            <select name="status" class="form-select">
                                @foreach (\App\Models\FormSubmission::STATUSES as $k => $v)<option value="{{ $k }}" @selected($submission->status === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-5"><label class="form-label small fw-semibold">Note (visible in internal history)</label><input name="note" class="form-control" placeholder="Optional note"></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Update status</button></div>
                    </form>
                    @if (in_array($submission->status, ['pending_review', 'under_review'], true))
                        <hr>
                        <div class="d-flex gap-2 flex-wrap">
                            <form method="POST" action="{{ route('admin.submissions.accept', $submission) }}">@csrf<button class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Accept request</button></form>
                            <form method="POST" action="{{ route('admin.submissions.reject', $submission) }}" class="d-flex gap-2">@csrf
                                <input name="note" class="form-control form-control-sm" placeholder="Rejection reason (optional)" style="max-width:260px">
                                <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Reject</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-pencil-square me-1"></i>Job details</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.submissions.job.update', $submission) }}">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label small fw-semibold">Job title</label><input name="title" value="{{ old('title', $job->title) }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Priority</label>
                                <select name="priority" class="form-select">@foreach (\App\Models\Job::PRIORITIES as $k => $v)<option value="{{ $k }}" @selected($job->priority === $k)>{{ $v }}</option>@endforeach</select>
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Price payable ({{ $currency }})</label><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $job->price) }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Due date</label><input type="date" name="due_date" value="{{ old('due_date', $job->due_date ? $job->due_date->toDateString() : '') }}" class="form-control"></div>
                            <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Save job details</button></div>
                            <div class="col-12"><label class="form-label small fw-semibold">Job description / internal instructions</label><textarea name="description" class="form-control" rows="2">{{ old('description', $job->description) }}</textarea></div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if ($u->hasPermission('jobs.assign'))
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-person-check me-1"></i>Assign job</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.submissions.assign', $submission) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-5"><label class="form-label small fw-semibold">Assign to</label>
                            <select name="assigned_to" class="form-select" required>
                                <option value="">Select staff member…</option>
                                @foreach ($staff as $member)<option value="{{ $member->id }}" @selected((int) $job->assigned_to === (int) $member->id)>{{ $member->name }} ({{ ucwords(str_replace('_', ' ', $member->role)) }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Note</label><input name="note" class="form-control" placeholder="Optional note for the assignee"></div>
                        <div class="col-md-3"><button class="btn btn-outline-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i>Assign job</button></div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-clipboard-data me-1"></i>Job summary</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Status</span><span class="badge bg-secondary">{{ $job->statusLabel() }}</span></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Assigned to</span><strong>{{ $job->assignee->name ?? 'Unassigned' }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Priority</span><strong>{{ ucfirst($job->priority) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Due date</span><strong>{{ $job->due_date ? $job->due_date->format('M d, Y') : '—' }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Price payable</span><strong>{{ $currency }} {{ number_format((float) $job->price, 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Paid</span><strong>{{ $currency }} {{ number_format($job->paidTotal(), 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Balance</span><strong class="text-danger">{{ $currency }} {{ number_format($job->balanceDue(), 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Payment status</span><span class="badge bg-{{ $job->payment_status === 'paid' ? 'success' : 'warning text-dark' }}">{{ $job->paymentStatusLabel() }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-secondary">Delivery</span><strong>{{ $job->delivery_authorized ? 'Authorized ' . $job->delivery_authorized_at?->format('M d, Y') : 'Not authorized' }}</strong></div>
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cash-coin me-1"></i>Payments</span>
                @if ($u->hasPermission('payments.record'))<a href="{{ route('admin.payments.create', ['job_id' => $job->id]) }}" class="btn btn-sm btn-outline-primary">Record payment</a>@endif
            </div>
            <div class="list-group list-group-flush">
                @forelse ($job->payments as $payment)
                    <div class="list-group-item small">
                        <div class="d-flex justify-content-between"><strong>{{ $currency }} {{ number_format((float) $payment->amount_paid, 2) }}</strong><span class="badge bg-{{ $payment->statusBadgeClass() }}">{{ $payment->statusLabel() }}</span></div>
                        <div class="text-secondary">{{ ucwords(str_replace('_', ' ', $payment->method)) }} · {{ $payment->payment_date->format('M d, Y') }} · by {{ $payment->recorder->name ?? '—' }}</div>
                        @if ($payment->transaction_ref)<div class="text-secondary">Txn: {{ $payment->transaction_ref }}</div>@endif
                    </div>
                @empty
                    <div class="list-group-item small text-secondary">No payments recorded.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i>Status history</div>
            <div class="card-body">
                <div class="timeline">
                    @foreach ($job->statusHistories as $history)
                        <div class="timeline-item">
                            <div class="fw-semibold small">{{ \App\Models\FormSubmission::STATUSES[$history->to_status] ?? $history->to_status }}</div>
                            <div class="small text-secondary">{{ $history->user->name ?? 'Customer / System' }} · {{ $history->created_at?->format('M d, Y H:i') }}</div>
                            @if ($history->note)<div class="small">{{ $history->note }}</div>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-journal-text me-1"></i>Internal notes</div>
            <div class="card-body">
                @if ($u->hasPermission('requests.process'))
                    <form method="POST" action="{{ route('admin.submissions.notes', $submission) }}" class="mb-3">
                        @csrf
                        <textarea name="note" class="form-control form-control-sm mb-2" rows="2" placeholder="Add a private note (never shown to customers)" required></textarea>
                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Add note</button>
                    </form>
                @endif
                @forelse ($job->internalNotes as $note)
                    <div class="border-bottom pb-2 mb-2 small">
                        <div>{{ $note->note }}</div>
                        <div class="text-secondary">{{ $note->user->name ?? 'System' }} · {{ $note->created_at?->format('M d, Y H:i') }}</div>
                    </div>
                @empty
                    <div class="small text-secondary">No internal notes yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
