<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\JobInternalNote;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FileService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Support\FormFieldTypes;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    private function canViewAll(User $user): bool
    {
        return $user->isBusinessAdmin() || $user->hasPermission('jobs.view_all');
    }

    private function authorizeJob(User $user, Job $job): void
    {
        if ((int) $job->business_id !== (int) $user->business_id) {
            abort(404);
        }
        if (! $this->canViewAll($user) && (int) $job->assigned_to !== (int) $user->id) {
            abort(403, 'This job is not assigned to you.');
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Job::with(['submission', 'assignee'])->latest();

        if (! $this->canViewAll($user)) {
            $query->where('assigned_to', $user->id);
        } elseif ($assignedTo = $request->query('assigned_to')) {
            $query->where('assigned_to', $assignedTo);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                    ->orWhereHas('submission', fn ($s) => $s->where('reference_no', 'like', "%{$q}%")->orWhere('customer_name', 'like', "%{$q}%"));
            });
        }

        $jobs = $query->paginate(15)->withQueryString();
        $staff = $this->canViewAll($user)
            ? User::where('business_id', $user->business_id)->whereIn('role', [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF])->where('status', 'active')->orderBy('name')->get()
            : collect();

        return view('business.jobs.index', compact('jobs', 'staff'));
    }

    public function show(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        $job->load(['submission.form', 'submission.customer', 'submission.answers', 'submission.attachments', 'assignee', 'statusHistories.user', 'internalNotes.user', 'payments.recorder', 'attachments', 'assignments.user']);
        $staff = $this->canViewAll($user)
            ? User::where('business_id', $user->business_id)->whereIn('role', [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF])->where('status', 'active')->orderBy('name')->get()
            : collect();

        return view('business.jobs.show', compact('job', 'staff'));
    }

    public function updateStatus(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Job::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $from = $job->status;
        PaymentService::changeStatus($job, $data['status'], $user, $data['note'] ?? null);
        $job->submission->update(['status' => $data['status']]);

        NotificationService::notifyPermission(
            $job->business_id,
            'requests.view',
            'job_status_changed',
            'Job status updated: ' . $job->submission->reference_no,
            $user->name . ' changed status from ' . (Job::STATUSES[$from] ?? $from) . ' to ' . Job::STATUSES[$data['status']] . '.',
            ['job_id' => $job->id],
            route('admin.jobs.show', $job->id)
        );
        ActivityLogger::log('job.status_updated', 'Job ' . $job->submission->reference_no . ' status changed to ' . Job::STATUSES[$data['status']], $job, ['from' => $from, 'to' => $data['status']]);

        return back()->with('success', 'Job status updated to ' . Job::STATUSES[$data['status']] . '.');
    }

    public function addNote(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        JobInternalNote::create([
            'business_id' => $job->business_id,
            'job_id' => $job->id,
            'user_id' => $user->id,
            'note' => $data['note'],
            'created_at' => now(),
        ]);

        return back()->with('success', 'Internal note added.');
    }

    public function uploadCompleted(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['file', 'mimes:' . implode(',', FileService::ALLOWED_EXTENSIONS), 'max:' . FileService::MAX_KB],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($request->file('files', []) as $file) {
            FileService::storeUploaded($file, $job->business_id, $job->submission_id, 'completed_work', $job->id, $user->id, true);
        }

        if (! in_array($job->status, ['completed', 'ready_for_delivery', 'delivered'], true)) {
            PaymentService::changeStatus($job, 'completed', $user, $request->input('note') ?: 'Completed work uploaded');
            $job->submission->update(['status' => 'completed']);
        }

        NotificationService::notifyPermission(
            $job->business_id,
            'requests.view',
            'work_completed',
            'Completed work uploaded',
            'Completed files were uploaded for ' . $job->submission->reference_no . '.',
            ['job_id' => $job->id],
            route('admin.jobs.show', $job->id)
        );
        ActivityLogger::log('file.uploaded', 'Completed work uploaded for ' . $job->submission->reference_no, $job);

        return back()->with('success', 'Completed files uploaded.');
    }

    public function deleteAttachment(Request $request, Job $job, Attachment $attachment)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        abort_unless((int) $attachment->job_id === (int) $job->id && (int) $attachment->business_id === (int) $job->business_id, 404);
        FileService::delete($attachment);
        ActivityLogger::log('file.deleted', 'Attachment removed from ' . $job->submission->reference_no, $job);

        return back()->with('success', 'File removed.');
    }

    public function authorizeDelivery(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        $data = $request->validate(['delivery_message' => ['nullable', 'string', 'max:1000']]);
        $job->update([
            'delivery_authorized' => true,
            'delivery_authorized_at' => now(),
            'delivery_message' => $data['delivery_message'] ?? null,
        ]);
        if (in_array($job->status, ['completed', 'ready_for_delivery'], true)) {
            PaymentService::changeStatus($job, 'ready_for_delivery', $user, 'Delivery authorized');
            $job->submission->update(['status' => 'ready_for_delivery']);
        }
        ActivityLogger::log('job.delivery_authorized', 'Delivery authorized for ' . $job->submission->reference_no, $job);

        return back()->with('success', 'Customer can now download completed files from the tracking page.');
    }

    public function markDelivered(Request $request, Job $job)
    {
        $user = $request->user();
        $this->authorizeJob($user, $job);
        PaymentService::changeStatus($job, 'delivered', $user, 'Marked as delivered');
        $job->submission->update(['status' => 'delivered']);
        ActivityLogger::log('job.delivered', 'Request ' . $job->submission->reference_no . ' marked as delivered', $job);

        return back()->with('success', 'Request marked as delivered.');
    }
}
