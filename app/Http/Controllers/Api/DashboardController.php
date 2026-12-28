<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Customer;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return response()->json(['data' => $this->superAdminPayload()]);
        }

        $bid = (int) $user->business_id;
        $canFinance = $user->hasPermission('finance.view');
        $finance = $canFinance ? FinanceController::summaryPayload($bid) : null;
        $unread = Notification::where('user_id', $user->id)->whereNull('read_at')->count();

        if ($user->isStaff() && ! $user->hasPermission('jobs.view_all')) {
            $jobs = Job::withoutGlobalScopes()->with(['submission:id,reference_no,customer_name,customer_phone,status,form_title,created_at'])
                ->where('business_id', $bid)->where('assigned_to', $user->id)->latest()->get();
            $stats = [
                'assigned' => $jobs->count(),
                'active' => $jobs->whereNotIn('status', ['completed', 'ready_for_delivery', 'delivered', 'cancelled', 'rejected'])->count(),
                'completed' => $jobs->whereIn('status', ['completed', 'ready_for_delivery', 'delivered'])->count(),
                'urgent' => $jobs->whereIn('priority', ['high', 'urgent'])->whereNotIn('status', ['completed', 'delivered', 'cancelled', 'rejected'])->count(),
            ];
            $recent = $jobs->take(6)->map(fn (Job $job) => $job->submission ? RequestController::present($job->submission->setRelation('job', $job)) : null)->filter()->values();

            return response()->json(['data' => [
                'role' => 'staff',
                'stats' => $stats,
                'staff_view' => true,
                'finance' => $finance,
                'recent_requests' => $recent,
                'unread_notifications' => $unread,
            ]]);
        }

        $stats = [
            'total_requests' => FormSubmission::withoutGlobalScopes()->where('business_id', $bid)->count(),
            'pending_requests' => FormSubmission::withoutGlobalScopes()->where('business_id', $bid)->whereIn('status', ['pending_review', 'under_review'])->count(),
            'in_progress_jobs' => Job::withoutGlobalScopes()->where('business_id', $bid)->whereIn('status', ['accepted', 'payment_confirmed', 'in_progress', 'completed', 'ready_for_delivery'])->count(),
            'completed_jobs' => Job::withoutGlobalScopes()->where('business_id', $bid)->whereIn('status', ['completed', 'ready_for_delivery', 'delivered'])->count(),
            'customers' => Customer::withoutGlobalScopes()->where('business_id', $bid)->whereNull('deleted_at')->count(),
            'staff' => User::where('business_id', $bid)->where('role', User::ROLE_STAFF)->where('status', 'active')->count(),
        ];

        $recent = FormSubmission::withoutGlobalScopes()->with(['job.assignee', 'form'])
            ->where('business_id', $bid)->latest()->limit(6)->get()
            ->map(fn (FormSubmission $s) => RequestController::present($s))->values();

        return response()->json(['data' => [
            'role' => $user->role,
            'stats' => $stats,
            'staff_view' => false,
            'finance' => $finance,
            'recent_requests' => $recent,
            'unread_notifications' => $unread,
        ]]);
    }

    private function superAdminPayload(): array
    {
        $businesses = Business::all();
        $stats = [
            'businesses_total' => $businesses->count(),
            'businesses_active' => $businesses->where('status', 'active')->count(),
            'businesses_expired' => $businesses->where('status', 'expired')->count(),
            'businesses_suspended' => $businesses->where('status', 'suspended')->count(),
            'requests_total' => FormSubmission::withoutGlobalScopes()->count(),
            'users_total' => User::withoutGlobalScopes()->whereNull('deleted_at')->count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
        ];

        $recent = Business::withCount(['users', 'submissions', 'jobs'])->latest()->limit(6)->get()
            ->map(fn (Business $b) => SuperAdminController::presentBusiness($b))->values();

        return [
            'role' => 'super_admin',
            'stats' => $stats,
            'recent_businesses' => $recent,
            'unread_notifications' => Notification::where('user_id', auth()->id())->whereNull('read_at')->count(),
        ];
    }
}
