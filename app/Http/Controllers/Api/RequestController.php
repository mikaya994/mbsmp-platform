<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\JobAssignment;
use App\Models\JobInternalNote;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FileService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RequestController extends Controller
{
    /** Staff with requests.view see every tenant request; otherwise only jobs assigned to them. */
    private function canSeeAll(User $user): bool
    {
        return $user->isBusinessAdmin() || $user->hasPermission('requests.view');
    }

    private function canProcessJob(User $user, Job $job): bool
    {
        if ($user->isBusinessAdmin() || $user->hasPermission('jobs.view_all')) {
            return true;
        }

        return (int) $job->assigned_to === (int) $user->id;
    }

    private function findSubmission(Request $request, $id): FormSubmission
    {
        $submission = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $request->user()->business_id)
            ->where('id', (int) $id)
            ->first();

        if (! $submission) {
            abort(404, 'Request not found.');
        }

        return $submission;
    }

    private function authorizeView(User $user, FormSubmission $submission): void
    {
        if ($this->canSeeAll($user)) {
            return;
        }
        $job = $submission->job;
        if ($user->hasPermission('jobs.view') && $job && (int) $job->assigned_to === (int) $user->id) {
            return;
        }
        abort(403, 'This request is not assigned to you.');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = FormSubmission::withoutGlobalScopes()
            ->with(['form:id,title', 'job.assignee:id,name'])
            ->where('business_id', $user->business_id);

        if (! $this->canSeeAll($user)) {
            if (! $user->hasPermission('jobs.view')) {
                abort(403, 'You do not have permission to view requests.');
            }
            $query->whereHas('job', fn ($q) => $q->where('assigned_to', $user->id));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($request->query('assigned') === 'me') {
            $query->whereHas('job', fn ($q) => $q->where('assigned_to', $user->id));
        }
        if ($request->boolean('active')) {
            $query->whereNotIn('status', ['delivered', 'cancelled', 'rejected']);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('reference_no', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('customer_email', 'like', "%{$q}%");
            });
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $page = $query->latest()->paginate(15);

        return response()->json([
            'data' => collect($page->items())->map(fn (FormSubmission $s) => self::present($s))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(Request $request, $id)
    {
        $submission = $this->findSubmission($request, $id);
        $this->authorizeView($request->user(), $submission);

        return response()->json(['data' => $this->detailPayload($submission, $request->user())]);
    }

    public function updateStatus(Request $request, $id)
    {
        $submission = $this->findSubmission($request, $id);
        $user = $request->user();
        $this->authorizeProcess($user, $submission);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(FormSubmission::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $job = $submission->job;
        if (! $job) {
            throw ValidationException::withMessages(['status' => 'This request has no job record.']);
        }

        $from = $submission->status;
        PaymentService::changeStatus($job, $data['status'], $user, $data['note'] ?? null);
        $submission->update(['status' => $data['status']]);

        if ($job->assigned_to && (int) $job->assigned_to !== (int) $user->id) {
            if ($assignee = User::find($job->assigned_to)) {
                NotificationService::notify(
                    $assignee,
                    'job_status_changed',
                    'Job status updated',
                    $submission->reference_no . ': ' . ($from ? FormSubmission::STATUSES[$from] : '—') . ' → ' . FormSubmission::STATUSES[$data['status']],
                    ['job_id' => $job->id],
                    route('admin.jobs.show', $job->id),
                    $submission->business_id
                );
            }
        }
        ActivityLogger::log('request.status_updated', 'Request ' . $submission->reference_no . ' status changed to ' . FormSubmission::STATUSES[$data['status']], $submission, ['from' => $from, 'to' => $data['status'], 'channel' => 'api']);

        return response()->json([
            'message' => 'Request status updated to ' . FormSubmission::STATUSES[$data['status']] . '.',
            'data' => $this->detailPayload($submission->fresh(), $user),
        ]);
    }

    public function assign(Request $request, $id)
    {
        $submission = $this->findSubmission($request, $id);
        $user = $request->user();
        $businessId = (int) $user->business_id;

        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')
                ->where('business_id', $businessId)->where('status', 'active')->whereNull('deleted_at')],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $job = $submission->job;
        if (! $job) {
            throw ValidationException::withMessages(['assigned_to' => 'This request has no job record.']);
        }
        $assignee = User::where('business_id', $businessId)->findOrFail($data['assigned_to']);
        if (! in_array($assignee->role, [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF], true)) {
            throw ValidationException::withMessages(['assigned_to' => 'Select a staff member or business admin.']);
        }

        $job->update(['assigned_to' => $assignee->id]);
        JobAssignment::create([
            'business_id' => $businessId,
            'job_id' => $job->id,
            'user_id' => $assignee->id,
            'assigned_by' => $user->id,
            'note' => $data['note'] ?? null,
            'created_at' => now(),
        ]);

        if ($job->status === 'pending_review') {
            PaymentService::changeStatus($job, 'under_review', $user, 'Assigned to ' . $assignee->name);
            $submission->update(['status' => 'under_review']);
        }

        NotificationService::notify($assignee, 'job_assigned', 'New job assigned', 'You were assigned request ' . $submission->reference_no . ' — ' . $submission->form_title, ['job_id' => $job->id], route('admin.jobs.show', $job->id), $businessId);
        ActivityLogger::log('job.assigned', 'Request ' . $submission->reference_no . ' assigned to ' . $assignee->name, $submission, ['assigned_to' => $assignee->id, 'channel' => 'api']);

        return response()->json([
            'message' => 'Job assigned to ' . $assignee->name . '.',
            'data' => $this->detailPayload($submission->fresh(), $user),
        ]);
    }

    public function addNote(Request $request, $id)
    {
        $submission = $this->findSubmission($request, $id);
        $user = $request->user();
        $this->authorizeProcess($user, $submission);

        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $job = $submission->job;
        if (! $job) {
            throw ValidationException::withMessages(['note' => 'This request has no job record.']);
        }

        JobInternalNote::create([
            'business_id' => $submission->business_id,
            'job_id' => $job->id,
            'user_id' => $user->id,
            'note' => $data['note'],
            'created_at' => now(),
        ]);
        ActivityLogger::log('job.note_added', 'Internal note added to ' . $submission->reference_no, $submission, ['channel' => 'api']);

        return response()->json([
            'message' => 'Internal note added.',
            'data' => $this->detailPayload($submission->fresh(), $user),
        ]);
    }

    /** Update status through the job endpoint (used by staff working their assigned jobs). */
    public function jobStatus(Request $request, $jobId)
    {
        $user = $request->user();
        $job = Job::withoutGlobalScopes()->where('business_id', $user->business_id)->where('id', (int) $jobId)->first();
        if (! $job) {
            abort(404, 'Job not found.');
        }
        if (! $this->canProcessJob($user, $job)) {
            abort(403, 'This job is not assigned to you.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(FormSubmission::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $submission = FormSubmission::withoutGlobalScopes()->findOrFail($job->submission_id);
        abort_unless((int) $submission->business_id === (int) $user->business_id, 404);

        $from = $submission->status;
        PaymentService::changeStatus($job, $data['status'], $user, $data['note'] ?? null);
        $submission->update(['status' => $data['status']]);
        ActivityLogger::log('request.status_updated', 'Request ' . $submission->reference_no . ' status changed to ' . FormSubmission::STATUSES[$data['status']], $submission, ['from' => $from, 'to' => $data['status'], 'channel' => 'api', 'job_id' => $job->id]);

        return response()->json([
            'message' => 'Job status updated to ' . FormSubmission::STATUSES[$data['status']] . '.',
            'data' => $this->detailPayload($submission->fresh(), $user),
        ]);
    }

    public function uploadCompleted(Request $request, $jobId)
    {
        $user = $request->user();
        $job = Job::withoutGlobalScopes()->where('business_id', $user->business_id)->where('id', (int) $jobId)->first();
        if (! $job) {
            abort(404, 'Job not found.');
        }
        if (! $this->canProcessJob($user, $job)) {
            abort(403, 'This job is not assigned to you.');
        }

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['file', 'mimes:' . implode(',', FileService::ALLOWED_EXTENSIONS), 'max:' . FileService::MAX_KB],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($request->file('files', []) as $file) {
            FileService::storeUploaded($file, $job->business_id, $job->submission_id, 'completed_work', $job->id, $user->id, true);
        }

        $submission = FormSubmission::withoutGlobalScopes()->findOrFail($job->submission_id);
        if (! in_array($job->status, ['completed', 'ready_for_delivery', 'delivered'], true)) {
            PaymentService::changeStatus($job, 'completed', $user, $request->input('note') ?: 'Completed work uploaded');
            $submission->update(['status' => 'completed']);
        }

        NotificationService::notifyPermission(
            $job->business_id,
            'requests.view',
            'work_completed',
            'Completed work uploaded',
            'Completed files were uploaded for ' . $submission->reference_no . '.',
            ['job_id' => $job->id],
            route('admin.jobs.show', $job->id)
        );
        ActivityLogger::log('file.uploaded', 'Completed work uploaded for ' . $submission->reference_no, $job, ['channel' => 'api']);

        return response()->json([
            'message' => 'Completed files uploaded.',
            'data' => $this->detailPayload($submission->fresh(), $user),
        ]);
    }

    public function attachment(Request $request, $id, $attachmentId)
    {
        $submission = $this->findSubmission($request, $id);
        $user = $request->user();
        $this->authorizeView($user, $submission);

        $attachment = Attachment::withoutGlobalScopes()
            ->where('business_id', $user->business_id)
            ->where('submission_id', $submission->id)
            ->where('id', (int) $attachmentId)
            ->first();
        if (! $attachment) {
            abort(404, 'File not found.');
        }

        return FileService::download($attachment);
    }

    private function authorizeProcess(User $user, FormSubmission $submission): void
    {
        if (! $user->hasPermission('requests.process') && ! $user->hasPermission('jobs.process')) {
            abort(403, 'You do not have permission to process requests.');
        }
        $job = $submission->job;
        if ($user->isStaff() && ! $user->hasPermission('jobs.view_all') && $user->hasPermission('jobs.process') && ! $user->hasPermission('requests.process')) {
            if (! $job || (int) $job->assigned_to !== (int) $user->id) {
                abort(403, 'This job is not assigned to you.');
            }
        }
    }

    private function detailPayload(FormSubmission $submission, User $user): array
    {
        $submission->load([
            'form:id,title', 'customer', 'answers', 'attachments',
            'job.assignee:id,name', 'job.statusHistories.user:id,name', 'job.internalNotes.user:id,name',
            'job.payments', 'job.assignments.user:id,name', 'job.assignments.assigner:id,name',
        ]);

        $data = self::present($submission);
        $job = $submission->job;

        $data['customer'] = $submission->customer ? [
            'id' => $submission->customer->id,
            'name' => $submission->customer->name,
            'phone' => $submission->customer->phone,
            'email' => $submission->customer->email,
            'address' => $submission->customer->address,
            'notes' => $submission->customer->notes,
        ] : null;
        $data['answers'] = $submission->answers->map(fn ($a) => [
            'label' => $a->field_label,
            'value' => $a->value,
        ])->values();
        $data['attachments'] = $submission->attachments->map(fn (Attachment $a) => [
            'id' => $a->id,
            'name' => $a->original_name,
            'type' => $a->type,
            'mime' => $a->mime,
            'size' => (int) $a->size,
            'customer_visible' => (bool) $a->customer_visible,
            'created_at' => $a->created_at ? $a->created_at->toIso8601String() : null,
            'download_path' => '/requests/' . $submission->id . '/attachments/' . $a->id,
        ])->values();
        $data['job'] = $job ? [
            'id' => $job->id,
            'title' => $job->title,
            'description' => $job->description,
            'status' => $job->status,
            'status_label' => FormSubmission::STATUSES[$job->status] ?? $job->status,
            'priority' => $job->priority,
            'price' => $job->price !== null ? (float) $job->price : null,
            'payment_status' => $job->payment_status,
            'due_date' => $job->due_date ? $job->due_date->toDateString() : null,
            'assigned_to' => $job->assigned_to,
            'assignee_name' => $job->assignee ? $job->assignee->name : null,
            'delivery_authorized' => (bool) $job->delivery_authorized,
            'completed_at' => $job->completed_at ? $job->completed_at->toIso8601String() : null,
            'delivered_at' => $job->delivered_at ? $job->delivered_at->toIso8601String() : null,
        ] : null;
        $data['history'] = $job ? $job->statusHistories->map(fn ($h) => [
            'from' => $h->from_status,
            'from_label' => $h->from_status ? (FormSubmission::STATUSES[$h->from_status] ?? $h->from_status) : null,
            'to' => $h->to_status,
            'to_label' => FormSubmission::STATUSES[$h->to_status] ?? $h->to_status,
            'note' => $h->note,
            'changed_by' => $h->user ? $h->user->name : null,
            'at' => $h->created_at ? $h->created_at->toIso8601String() : null,
        ])->values() : [];
        $data['notes'] = $job ? $job->internalNotes->map(fn ($n) => [
            'id' => $n->id,
            'note' => $n->note,
            'user' => $n->user ? $n->user->name : null,
            'at' => $n->created_at ? $n->created_at->toIso8601String() : null,
        ])->values() : [];
        $data['payments'] = $job ? $job->payments->map(fn ($p) => [
            'id' => $p->id,
            'amount_payable' => (float) $p->amount_payable,
            'amount_paid' => (float) $p->amount_paid,
            'method' => $p->method,
            'status' => $p->status,
            'payment_date' => $p->payment_date ? (string) $p->payment_date : null,
        ])->values() : [];
        $data['can'] = [
            'process' => $user->hasPermission('requests.process') || $user->hasPermission('jobs.process'),
            'assign' => $user->hasPermission('jobs.assign'),
            'upload' => $user->hasPermission('files.upload'),
        ];

        return $data;
    }

    /** Compact list item shared by the requests list and the dashboard. */
    public static function present(FormSubmission $s): array
    {
        $job = $s->job;

        return [
            'id' => $s->id,
            'reference_no' => $s->reference_no,
            'status' => $s->status,
            'status_label' => FormSubmission::STATUSES[$s->status] ?? $s->status,
            'customer_name' => $s->customer_name,
            'customer_phone' => $s->customer_phone,
            'customer_email' => $s->customer_email,
            'form_title' => $s->form_title,
            'submitted_at' => $s->submitted_at ? $s->submitted_at->toIso8601String() : null,
            'created_at' => $s->created_at ? $s->created_at->toIso8601String() : null,
            'job' => $job ? [
                'id' => $job->id,
                'title' => $job->title,
                'status' => $job->status,
                'priority' => $job->priority,
                'assigned_to' => $job->assigned_to,
                'assignee_name' => $job->assignee ? $job->assignee->name : null,
                'price' => $job->price !== null ? (float) $job->price : null,
                'payment_status' => $job->payment_status,
                'due_date' => $job->due_date ? $job->due_date->toDateString() : null,
            ] : null,
        ];
    }
}
