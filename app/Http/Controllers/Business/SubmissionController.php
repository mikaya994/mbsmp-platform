<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\FormSubmission;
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

class SubmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = FormSubmission::with(['form', 'job.assignee'])->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($formId = $request->query('form_id')) {
            $query->where('form_id', $formId);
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

        $submissions = $query->paginate(15)->withQueryString();
        $forms = \App\Models\Form::withoutGlobalScopes()->where('business_id', $request->user()->business_id)->orderBy('title')->get(['id', 'title']);

        return view('business.submissions.index', compact('submissions', 'forms'));
    }

    public function show(FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) auth()->user()->business_id, 404);
        $submission->load([
            'form', 'customer', 'answers', 'attachments',
            'job.assignee', 'job.statusHistories.user', 'job.internalNotes.user',
            'job.payments.recorder', 'job.assignments.user', 'job.assignments.assigner',
        ]);
        $staff = User::where('business_id', $submission->business_id)
            ->whereIn('role', [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF])
            ->where('status', 'active')
            ->orderBy('name')->get();

        return view('business.submissions.show', compact('submission', 'staff'));
    }

    public function updateStatus(Request $request, FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) $request->user()->business_id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(FormSubmission::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $job = $submission->job;
        $from = $submission->status;
        PaymentService::changeStatus($job, $data['status'], $request->user(), $data['note'] ?? null);
        $submission->update(['status' => $data['status']]);

        if ($job->assigned_to && $job->assigned_to !== $request->user()->id) {
            if ($assignee = User::find($job->assigned_to)) {
                NotificationService::notify($assignee, 'job_status_changed', 'Job status updated', $submission->reference_no . ': ' . ($from ? FormSubmission::STATUSES[$from] : '—') . ' → ' . FormSubmission::STATUSES[$data['status']], ['job_id' => $job->id], route('admin.jobs.show', $job->id), $submission->business_id);
            }
        }
        ActivityLogger::log('request.status_updated', 'Request ' . $submission->reference_no . ' status changed to ' . FormSubmission::STATUSES[$data['status']], $submission, ['from' => $from, 'to' => $data['status']]);

        return back()->with('success', 'Request status updated to ' . FormSubmission::STATUSES[$data['status']] . '.');
    }

    public function accept(Request $request, FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) $request->user()->business_id, 404);
        PaymentService::changeStatus($submission->job, 'accepted', $request->user(), $request->input('note') ?: 'Request accepted');
        $submission->update(['status' => 'accepted']);
        ActivityLogger::log('request.accepted', 'Request ' . $submission->reference_no . ' accepted', $submission);

        return back()->with('success', 'Request accepted.');
    }

    public function reject(Request $request, FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) $request->user()->business_id, 404);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        PaymentService::changeStatus($submission->job, 'rejected', $request->user(), $data['note'] ?? 'Request rejected');
        $submission->update(['status' => 'rejected']);
        ActivityLogger::log('request.rejected', 'Request ' . $submission->reference_no . ' rejected', $submission, ['note' => $data['note'] ?? null]);

        return back()->with('success', 'Request rejected.');
    }

    public function assign(Request $request, FormSubmission $submission)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $submission->business_id === (int) $businessId, 404);
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')->where('business_id', $businessId)->where('status', 'active')->whereNull('deleted_at')],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $job = $submission->job;
        $assignee = User::where('business_id', $businessId)->findOrFail($data['assigned_to']);
        if (! in_array($assignee->role, [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF], true)) {
            throw ValidationException::withMessages(['assigned_to' => 'Select a staff member or business admin.']);
        }

        $job->update(['assigned_to' => $assignee->id]);
        JobAssignment::create([
            'business_id' => $businessId,
            'job_id' => $job->id,
            'user_id' => $assignee->id,
            'assigned_by' => $request->user()->id,
            'note' => $data['note'] ?? null,
            'created_at' => now(),
        ]);

        if ($job->status === 'pending_review') {
            PaymentService::changeStatus($job, 'under_review', $request->user(), 'Assigned to ' . $assignee->name);
            $submission->update(['status' => 'under_review']);
        }

        NotificationService::notify($assignee, 'job_assigned', 'New job assigned', 'You were assigned request ' . $submission->reference_no . ' — ' . $submission->form_title, ['job_id' => $job->id], route('admin.jobs.show', $job->id), $businessId);
        ActivityLogger::log('job.assigned', 'Request ' . $submission->reference_no . ' assigned to ' . $assignee->name, $submission, ['assigned_to' => $assignee->id]);

        return back()->with('success', 'Job assigned to ' . $assignee->name . '.');
    }

    public function updateJob(Request $request, FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) $request->user()->business_id, 404);
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(array_keys(\App\Models\Job::PRIORITIES))],
            'due_date' => ['nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);
        $job = $submission->job;
        $job->update([
            'title' => $data['title'] ?? $job->title,
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'due_date' => $data['due_date'] ?? null,
            'price' => $data['price'] ?? null,
        ]);
        PaymentService::syncJob($job);
        ActivityLogger::log('job.updated', 'Job details updated for ' . $submission->reference_no, $job);

        return back()->with('success', 'Job details saved.');
    }

    public function addNote(Request $request, FormSubmission $submission)
    {
        abort_unless((int) $submission->business_id === (int) $request->user()->business_id, 404);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        JobInternalNote::create([
            'business_id' => $submission->business_id,
            'job_id' => $submission->job->id,
            'user_id' => $request->user()->id,
            'note' => $data['note'],
            'created_at' => now(),
        ]);
        ActivityLogger::log('job.note_added', 'Internal note added to ' . $submission->reference_no, $submission);

        return back()->with('success', 'Internal note added.');
    }

    public function attachment(FormSubmission $submission, Attachment $attachment)
    {
        $user = auth()->user();
        abort_unless((int) $submission->business_id === (int) $user->business_id && (int) $attachment->business_id === (int) $user->business_id, 404);
        abort_unless((int) $attachment->submission_id === (int) $submission->id, 404);

        return FileService::download($attachment);
    }
}
