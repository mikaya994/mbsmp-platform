<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function range(Request $request): array
    {
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : null;
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : null;

        return [$from, $to];
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $report = ReportService::platform($from, $to);
        $chart = [
            'labels' => array_keys($report['registrations_by_month']),
            'data' => array_values($report['registrations_by_month']),
        ];

        return view('superadmin.reports.index', compact('report', 'chart', 'from', 'to'));
    }

    public function export(Request $request)
    {
        $report = ReportService::platform();

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Platform Report — ' . now()->toDateTimeString()]);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Total businesses', $report['total']]);
            fputcsv($out, ['Active', $report['active']]);
            fputcsv($out, ['Expired', $report['expired']]);
            fputcsv($out, ['Suspended', $report['suspended']]);
            fputcsv($out, ['Total requests', $report['total_requests']]);
            fputcsv($out, ['Total jobs', $report['total_jobs']]);
            fputcsv($out, ['Total business users', $report['total_users']]);
            fputcsv($out, []);
            fputcsv($out, ['Business Usage']);
            fputcsv($out, ['Business', 'Status', 'Expires', 'Users', 'Requests', 'Jobs']);
            foreach ($report['usage'] as $b) {
                fputcsv($out, [$b->name, $b->status, optional($b->subscription_expires_at)->toDateString(), $b->users_count, $b->submissions_count, $b->jobs_count]);
            }
            fclose($out);
        }, 'platform-report-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
