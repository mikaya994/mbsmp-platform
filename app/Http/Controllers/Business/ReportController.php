<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
        $report = ReportService::business($request->user()->business_id, $from, $to);
        $charts = [
            'monthly' => $report['monthly'],
            'statuses' => $report['status_counts'],
            'categories' => $report['by_category'],
            'services' => $report['by_service'],
        ];

        return view('business.reports.index', compact('report', 'charts', 'from', 'to'));
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $business = $request->user()->business;
        $report = ReportService::business($business->id, $from, $to);
        $format = $request->query('format', 'csv');
        $filename = 'report-' . $business->slug . '-' . now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('business.reports.pdf', ['report' => $report, 'business' => $business, 'from' => $from, 'to' => $to]);
            return $pdf->download($filename . '.pdf');
        }

        if ($format === 'xlsx') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet()->setTitle('Summary');
            $sheet->fromArray([
                ['Report', $business->name],
                ['Period', ($from ? $from->toDateString() : 'All time') . ' — ' . ($to ? $to->toDateString() : 'Now')],
                [],
                ['Metric', 'Value'],
                ['Total requests', $report['total_requests']],
                ['Pending requests', $report['pending_requests']],
                ['Completed jobs', $report['completed_jobs']],
                ['Cancelled jobs', $report['cancelled_jobs']],
                ['Income', $report['income']],
                ['Expenses', $report['expenses']],
                ['Profit', $report['profit']],
                ['Outstanding balance', $report['outstanding']],
            ]);
            $append = function ($sheet, array $row) {
                $sheet->fromArray([$row], null, 'A' . ($sheet->getHighestRow() + 1));
            };
            $cat = $spreadsheet->createSheet()->setTitle('By Category');
            $cat->fromArray([['Category', 'Requests']]);
            foreach ($report['by_category'] as $label => $total) {
                $append($cat, [$label, $total]);
            }
            $svc = $spreadsheet->createSheet()->setTitle('By Service');
            $svc->fromArray([['Service', 'Requests']]);
            foreach ($report['by_service'] as $label => $total) {
                $append($svc, [$label, $total]);
            }
            $staff = $spreadsheet->createSheet()->setTitle('Staff Performance');
            $staff->fromArray([['Staff', 'Total jobs', 'Completed', 'In progress', 'Cancelled']]);
            foreach ($report['staff_performance'] as $row) {
                $append($staff, [$row['name'], $row['total'], $row['completed'], $row['in_progress'], $row['cancelled']]);
            }
            $monthly = $spreadsheet->createSheet()->setTitle('Monthly');
            $monthly->fromArray([['Month', 'Income', 'Expenses', 'Profit']]);
            foreach ($report['monthly'] as $row) {
                $append($monthly, [$row['month'], $row['income'], $row['expenses'], $row['profit']]);
            }
            $spreadsheet->setActiveSheetIndex(0);
            $writer = new Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, $filename . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        return response()->streamDownload(function () use ($report, $business) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Report', $business->name]);
            fputcsv($out, ['Generated', now()->toDateTimeString()]);
            fputcsv($out, []);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Total requests', $report['total_requests']]);
            fputcsv($out, ['Pending requests', $report['pending_requests']]);
            fputcsv($out, ['Completed jobs', $report['completed_jobs']]);
            fputcsv($out, ['Cancelled jobs', $report['cancelled_jobs']]);
            fputcsv($out, ['Income', $report['income']]);
            fputcsv($out, ['Expenses', $report['expenses']]);
            fputcsv($out, ['Profit', $report['profit']]);
            fputcsv($out, ['Outstanding', $report['outstanding']]);
            fputcsv($out, []);
            fputcsv($out, ['Requests by Status']);
            foreach ($report['status_counts'] as $status => $total) {
                fputcsv($out, [$status, $total]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Requests by Category']);
            foreach ($report['by_category'] as $label => $total) {
                fputcsv($out, [$label, $total]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Requests by Service']);
            foreach ($report['by_service'] as $label => $total) {
                fputcsv($out, [$label, $total]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Staff Performance']);
            fputcsv($out, ['Staff', 'Total', 'Completed', 'In progress', 'Cancelled']);
            foreach ($report['staff_performance'] as $row) {
                fputcsv($out, [$row['name'], $row['total'], $row['completed'], $row['in_progress'], $row['cancelled']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Monthly Performance']);
            fputcsv($out, ['Month', 'Income', 'Expenses', 'Profit']);
            foreach ($report['monthly'] as $row) {
                fputcsv($out, [$row['month'], $row['income'], $row['expenses'], $row['profit']]);
            }
            fclose($out);
        }, $filename . '.csv', ['Content-Type' => 'text/csv']);
    }
}
