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
        $isDemo = auth()->user() && auth()->user()->isDemo();
        $report = ReportService::platform();
        $recentBusinesses = Business::withCount(['users', 'submissions', 'jobs'])->when($isDemo, fn ($q) => $q->where('is_demo', true))->latest()->limit(6)->get();
        $tickets = SupportTicket::with('business')->when($isDemo, fn ($q) => $q->whereIn('business_id', Business::where('is_demo', true)->pluck('id')))->whereIn('status', ['open', 'in_progress'])->latest()->limit(5)->get();
        $recentLogs = \App\Models\ActivityLog::with('user')->when($isDemo, fn ($q) => $q->whereIn('business_id', Business::where('is_demo', true)->pluck('id')))->latest('id')->limit(8)->get();

        $accounts = \App\Models\User::with('business')->when($isDemo, fn ($q) => $q->where('is_demo', true))->orderByRaw("CASE role WHEN 'super_admin' THEN 0 WHEN 'business_admin' THEN 1 ELSE 2 END")->orderBy('name')->limit(100)->get();

        $chartMonths = [];
        $chartCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $chartMonths[] = $m->format('M Y');
            $chartCounts[] = Business::when($isDemo, fn ($q) => $q->where('is_demo', true))->whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count();
        }

        return view('superadmin.dashboard', compact('report', 'recentBusinesses', 'tickets', 'recentLogs', 'chartMonths', 'chartCounts', 'accounts'));
    }
}
