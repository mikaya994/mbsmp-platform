@extends('layouts.app')
@php
    $u = auth()->user();
    $submission = $job->submission;
    $currency = $u->business->settings->currency;
    $canProcess = $u->hasPermission('jobs.process');
    $canUpload = $u->hasPermission('files.upload');
    $completedFiles = $job->attachments->where('type', 'completed_work');
    $submissionFiles = $submission->attachments->where('type', '!=', 'completed_work');
@endphp
@section('title', 'Job — ' . $submission->reference_no)
@section('content')
<div class="page-header">
    <div>
        <h1>{{ $submission->reference_no }}
            <span class="badge bg-secondary align-middle">{{ $job->statusLabel() }}</span>
            <span class="badge bg-{{ $job->payment_status === 'paid' ? 'success' : 'warning text-dark' }} align-middle">{{ $job->paymentStatusLabel() }}</span>
        </h1>
        <div class="lead-sm">{{ $job->title }} · {{ $job->assignee ? 'Assigned to ' . $job->assignee->name : 'Unassigned' }}</div>
    </div>
    <div class="d-flex gap-2">
        @if ($u->hasPermission('requests.view'))<a href="{{ route('admin.submissions.show', $submission) }}" class="btn btn-outline-primary">Request details</a>@endif
        <a href="{{ route('admin.jobs.index') }}" class="btn btn-light">Back to jobs</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-person me-1"></i>Customer & request</div>
            <div class="card-body">
                <div class="row g-3 small mb-3">
                    <div class="col-md-4"><span class="text-secondary d-block">Customer</span><strong>{{ $submission->customer_name }}</strong></div>
                    <div class="col-md-4"><span class="text-secondary d-block">Phone</span><strong>{{ $submission->customer_phone }}</strong></div>
                    <div class="col-md-4"><span class="text-secondary d-block">Email</span><strong>{{ $submission->customer_email ?: '—' }}</strong></div>
                </div>
                @if ($job->description)
                    <div class="alert alert-light border small mb-0"><strong>Job description:</strong> {{ $job->description }}</div>
                @endif
            </div>
        </div>

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-ui-checks me-1"></i>Customer answers</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width:32%">Question</th><th>Answer</th></tr></thead>
                    <tbody>
                    @forelse ($submission->answers as $answer)
                        <tr>
                            <td class="small fw-semibold">{{ $answer->field_label }}</td>
                            <td class="small">
                                @if ($answer->file_path)
                                    {{ $answer->value === 'Signed' ? 'Signed' : 'File uploaded' }}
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
            <div class="card-header"><i class="bi bi-paperclip me-1"></i>Customer uploaded documents</div>
            <div class="list-group list-group-flush">
                @forelse ($submissionFiles as $att)
                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div class="small"><i class="bi {{ $att->type === 'signature' ? 'bi-vector-pen' : 'bi-file-earmark-text' }} me-2"></i>{{ $att->original_name }} <span class="text-secondary">· {{ number_format($att->size / 1024, 1) }} KB</span></div>
                        @if ($u->hasPermission('requests.view'))<a href="{{ route('admin.submissions.attachment', [$submission, $att]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Download</a>@endif
                    </div>
                @empty
                    <div class="list-group-item small text-secondary">No customer files.</div>
                @endforelse
            </div>
        </div>

        @if ($canProcess)
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i>Update progress</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.jobs.status', $job) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-4"><label class="form-label small fw-semibold">Status</label>
                            <select name="status" class="form-select">@foreach (\App\Models\Job::STATUSES as $k => $v)<option value="{{ $k }}" @selected($job->status === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-5"><label class="form-label small fw-semibold">Progress note</label><input name="note" class="form-control" placeholder="e.g. Printing in progress"></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Update status</button></div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-cloud-arrow-up me-1"></i>Completed work files</div>
            <div class="card-body">
                @forelse ($completedFiles as $file)
                    <div class="d-flex justify-content-between align-items-center gap-2 border rounded p-2 mb-2">
                        <div class="small"><i class="bi bi-file-earmark-check text-success me-2"></i><strong>{{ $file->original_name }}</strong><span class="text-secondary"> · {{ number_format($file->size / 1024, 1) }} KB · {{ $file->created_at->format('M d, Y H:i') }} · {{ $file->customer_visible ? 'Customer visible' : 'Internal' }}</span></div>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.submissions.attachment', [$submission, $file]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                            @if ($canUpload)
                                <form method="POST" action="{{ route('admin.jobs.attachments.destroy', [$job, $file]) }}" data-confirm="Remove {{ $file->original_name }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="small text-secondary mb-3">No completed files uploaded yet.</div>
                @endforelse
                @if ($canUpload)
                    <form method="POST" action="{{ route('admin.jobs.upload', $job) }}" enctype="multipart/form-data" class="border rounded p-3 mt-2">
                        @csrf
                        <label class="form-label small fw-semibold">Upload completed work (PDF, JPG, PNG, DOC, DOCX, XLS, XLSX · max 5 MB each)</label>
                        <input type="file" name="files[]" class="form-control mb-2" multiple required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        <div class="d-flex gap-2"><input name="note" class="form-control form-control-sm" placeholder="Completion note (optional)"><button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-upload me-1"></i>Upload &amp; mark completed</button></div>
                        <div class="form-text">Uploading marks the job as Completed and notifies the team. Files become downloadable by the customer once delivery is authorized or payment is confirmed.</div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-journal-text me-1"></i>Internal notes</div>
            <div class="card-body">
                @if ($canProcess)
                    <form method="POST" action="{{ route('admin.jobs.notes', $job) }}" class="mb-3">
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

    <div class="col-xl-4">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-clipboard-data me-1"></i>Summary</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Price payable</span><strong>{{ $currency }} {{ number_format((float) $job->price, 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Paid</span><strong>{{ $currency }} {{ number_format($job->paidTotal(), 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Balance</span><strong class="text-danger">{{ $currency }} {{ number_format($job->balanceDue(), 2) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Priority</span><strong>{{ ucfirst($job->priority) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Due date</span><strong>{{ $job->due_date ? $job->due_date->format('M d, Y') : '—' }}</strong></div>
                <div class="d-flex justify-content-between py-1"><span class="text-secondary">Delivery authorized</span><strong>{{ $job->delivery_authorized ? 'Yes · ' . $job->delivery_authorized_at?->format('M d, Y') : 'No' }}</strong></div>
                @if ($u->hasPermission('payments.record'))<a href="{{ route('admin.payments.create', ['job_id' => $job->id]) }}" class="btn btn-sm btn-outline-primary w-100 mt-2"><i class="bi bi-cash-coin me-1"></i>Record payment</a>@endif
                @if ($u->hasPermission('payments.view'))<a href="{{ route('admin.submissions.show', $submission) }}" class="btn btn-sm btn-light w-100 mt-1">View payments &amp; history</a>@endif
            </div>
        </div>

        @if ($canProcess)
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-send-check me-1"></i>Delivery</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.jobs.authorize-delivery', $job) }}" class="mb-2">
                        @csrf
                        <label class="form-label small fw-semibold">Delivery message to customer (optional)</label>
                        <textarea name="delivery_message" class="form-control form-control-sm mb-2" rows="2" placeholder="e.g. Your documents are ready. Bring your receipt when collecting.">{{ $job->delivery_message }}</textarea>
                        <button class="btn btn-sm btn-success w-100"><i class="bi bi-unlock me-1"></i>{{ $job->delivery_authorized ? 'Update delivery authorization' : 'Authorize delivery downloads' }}</button>
                    </form>
                    @if ($job->status !== 'delivered')
                        <form method="POST" action="{{ route('admin.jobs.delivered', $job) }}" data-confirm="Mark this request as delivered?">@csrf<button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-check2-all me-1"></i>Mark as delivered</button></form>
                    @else
                        <div class="alert alert-success small mb-0 py-2">Delivered {{ $job->delivered_at?->format('M d, Y H:i') }}</div>
                    @endif
                    <div class="form-text mt-2">Customers can download completed files from the tracking page once delivery is authorized <em>or</em> payment is fully paid.</div>
                </div>
            </div>
        @endif

        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i>Progress history</div>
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

        @if ($job->assignments->isNotEmpty())
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-person-lines-fill me-1"></i>Assignment history</div>
                <ul class="list-group list-group-flush small">
                    @foreach ($job->assignments as $assignment)
                        <li class="list-group-item">{{ $assignment->user->name ?? '—' }} · by {{ $assignment->assigner->name ?? 'System' }} · {{ $assignment->created_at?->format('M d, Y H:i') }}@if ($assignment->note)<div class="text-secondary">{{ $assignment->note }}</div>@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
