<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\FormSubmission;
use App\Models\SupportTicket;
use App\Services\ReportService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $report = ReportService::platform();
        $recentBusinesses = Business::withCount(['users', 'submissions', 'jobs'])->latest()->limit(6)->get();
        $tickets = SupportTicket::with('business')->whereIn('status', ['open', 'in_progress'])->latest()->limit(5)->get();
        $recentLogs = \App\Models\ActivityLog::with('user')->latest('id')->limit(8)->get();

        $chartMonths = [];
        $chartCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $chartMonths[] = $m->format('M Y');
            $chartCounts[] = Business::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count();
        }

        return view('superadmin.dashboard', compact('report', 'recentBusinesses', 'tickets', 'recentLogs', 'chartMonths', 'chartCounts'));
    }
}
