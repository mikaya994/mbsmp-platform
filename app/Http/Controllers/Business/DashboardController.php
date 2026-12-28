<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\ReportService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $business = $user->business;
        $settings = $business->settings;

        if ($user->isStaff() && ! $user->hasPermission('jobs.view_all')) {
            $jobs = Job::with(['submission', 'assignee'])
                ->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id);
                })
                ->latest()
                ->get();

            $stats = [
                'assigned' => $jobs->count(),
                'active' => $jobs->whereNotIn('status', ['completed', 'ready_for_delivery', 'delivered', 'cancelled', 'rejected'])->count(),
                'completed' => $jobs->whereIn('status', ['completed', 'ready_for_delivery', 'delivered'])->count(),
                'urgent' => $jobs->whereIn('priority', ['high', 'urgent'])->whereNotIn('status', ['completed', 'delivered', 'cancelled', 'rejected'])->count(),
            ];
            $recentJobs = $jobs->take(8);
            $notifications = Notification::where('user_id', $user->id)->latest()->limit(6)->get();

            return view('business.staff-dashboard', compact('business', 'settings', 'stats', 'recentJobs', 'notifications'));
        }

        $bid = $business->id;
        $subBase = FormSubmission::where('business_id', $bid);
        $jobBase = Job::where('business_id', $bid);

        $stats = [
            'total_requests' => (clone $subBase)->count(),
            'pending_requests' => (clone $subBase)->whereIn('status', ['pending_review', 'under_review'])->count(),
            'in_progress_jobs' => (clone $jobBase)->whereIn('status', ['accepted', 'payment_confirmed', 'in_progress', 'completed', 'ready_for_delivery'])->count(),
            'completed_jobs' => (clone $jobBase)->whereIn('status', ['completed', 'ready_for_delivery', 'delivered'])->count(),
            'income_month' => FinanceService::income($bid, now()->startOfMonth(), now()->endOfMonth()),
            'outstanding' => FinanceService::outstanding($bid),
            'customers' => \App\Models\Customer::where('business_id', $bid)->count(),
            'staff' => User::where('business_id', $bid)->where('role', User::ROLE_STAFF)->where('status', 'active')->count(),
        ];

        $recentSubmissions = (clone $subBase)->with(['form', 'job.assignee'])->latest()->limit(7)->get();
        $recentJobs = (clone $jobBase)->with(['submission', 'assignee'])->latest()->limit(7)->get();
        $monthly = FinanceService::monthlySeries($bid, 6);
        $statusCounts = (clone $subBase)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        return view('business.dashboard', compact('business', 'settings', 'stats', 'recentSubmissions', 'recentJobs', 'monthly', 'statusCounts'));
    }
}
