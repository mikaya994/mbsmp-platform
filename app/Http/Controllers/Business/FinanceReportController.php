<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\PaymentMethods;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FinanceReportController extends Controller
{
    private function params(Request $request): array
    {
        $period = $request->query('period', 'monthly');
        $period = in_array($period, ['daily', 'weekly', 'monthly', 'annual'], true) ? $period : 'monthly';

        if ($period === 'daily') {
            $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfDay();
            $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        } elseif ($period === 'weekly') {
            $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfWeek();
            $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfWeek();
        } elseif ($period === 'annual') {
            $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfYear();
            $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfYear();
        } else {
            $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
            $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfMonth();
        }

        $filters = [
            'service_id' => $request->query('service_id') ? (int) $request->query('service_id') : null,
            'category_id' => $request->query('category_id') ? (int) $request->query('category_id') : null,
            'method' => $request->query('method') ?: null,
            'staff_id' => $request->query('staff_id') ? (int) $request->query('staff_id') : null,
        ];

        return [$period, $from, $to, $filters];
    }

    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        [$period, $from, $to, $filters] = $this->params($request);
        $report = FinanceService::financialReport($businessId, $from, $to, $period, $filters);
        $services = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'name_sw']);
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();
        $staff = User::where('business_id', $businessId)->whereIn('role', ['business_admin', 'staff'])->orderBy('name')->get(['id', 'name']);

        return view('business.finance_reports.index', compact('report', 'period', 'from', 'to', 'filters', 'services', 'categories', 'staff'));
    }

    public function export(Request $request)
    {
        $businessId = $request->user()->business_id;
        $business = $request->user()->business;
        [$period, $from, $to, $filters] = $this->params($request);
        $report = FinanceService::financialReport($businessId, $from, $to, $period, $filters);
        $format = $request->query('format', 'xlsx');
        $filename = 'financial-report-' . $business->slug . '-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '-' . $period;

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('business.finance_reports.pdf', [
                'report' => $report, 'business' => $business, 'period' => $period, 'from' => $from, 'to' => $to,
                'generatedBy' => $request->user()->name,
            ]);

            return $pdf->download($filename . '.pdf');
        }

        if ($format === 'xlsx') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet()->setTitle('Summary');
            $t = $report['totals'];
            $sheet->fromArray([
                ['Financial Report', $business->name],
                ['Period', ucfirst($period)],
                ['From', $from->toDateString()],
                ['To', $to->toDateString()],
                ['Generated', now()->toDateTimeString()],
                [],
                ['Metric', 'Amount'],
                ['Revenue (service income)', $t['revenue']],
                ['Operating expenses', $t['operating_expenses']],
                ['Operating profit (revenue - operating expenses)', $t['operating_profit']],
                ['Stock & product purchases (inventory, not COGS)', $t['stock_purchases']],
                ['Stock purchases paid (cash out)', $t['stock_purchases_paid']],
                ['Stock purchases outstanding', $t['stock_purchases_outstanding']],
                ['Opening cash', $t['opening']],
                ['Cash received', $t['cash_received']],
                ['Cash spent (expenses + stock paid)', $t['cash_spent']],
                ['Net cash movement', $t['net_cash_movement']],
                ['Closing cash', $t['closing']],
                ['Outstanding customer payments', $t['outstanding']],
            ]);
            $append = function ($sheet, array $row) {
                $sheet->fromArray([$row], null, 'A' . ($sheet->getHighestRow() + 1));
            };

            $timeline = $spreadsheet->createSheet()->setTitle('Performance by Period');
            $timeline->fromArray([['Period', 'Revenue', 'Operating expenses', 'Operating profit', 'Stock purchases', 'Stock paid', 'Net cash movement']]);
            foreach ($report['series'] as $row) {
                $append($timeline, [$row['label'], $row['income'], $row['expenses'], $row['profit'], $row['stock'], $row['stock_paid'], $row['net_cash']]);
            }

            $svc = $spreadsheet->createSheet()->setTitle('Income by Service');
            $svc->fromArray([['Service', 'Income']]);
            foreach ($report['by_service'] as $label => $total) {
                $append($svc, [$label, $total]);
            }

            $cat = $spreadsheet->createSheet()->setTitle('Expenses by Category');
            $cat->fromArray([['Category', 'Expenses']]);
            foreach ($report['by_category'] as $label => $total) {
                $append($cat, [$label, $total]);
            }

            $methods = $spreadsheet->createSheet()->setTitle('Payment Methods');
            $methods->fromArray([['Method', 'Income', 'Expenses']]);
            $methodKeys = array_unique(array_merge(array_keys($report['income_by_method']), array_keys($report['expense_by_method'])));
            foreach ($methodKeys as $method) {
                $append($methods, [PaymentMethods::label($method), $report['income_by_method'][$method] ?? 0, $report['expense_by_method'][$method] ?? 0]);
            }

            $staffSheet = $spreadsheet->createSheet()->setTitle('Staff');
            $staffSheet->fromArray([['Staff', 'Income recorded', 'Expenses / stock paid recorded']]);
            foreach ($report['by_staff'] as $name => $row) {
                $append($staffSheet, [$name, $row['income'] ?? 0, $row['expenses'] ?? 0]);
            }

            $inc = $spreadsheet->createSheet()->setTitle('Income Transactions');
            $inc->fromArray([['Date & time', 'Service', 'Amount', 'Method', 'Reference', 'Description', 'Recorded by', 'Status']]);
            foreach ($report['incomes'] as $tx) {
                $append($inc, [$tx->transaction_at->format('Y-m-d H:i'), $tx->service ? $tx->service->name : $tx->service_name, (float) $tx->amount, PaymentMethods::label($tx->payment_method), $tx->reference, $tx->description, $tx->recorder->name ?? '', $tx->status]);
            }

            $exp = $spreadsheet->createSheet()->setTitle('Expenses');
            $exp->fromArray([['Date', 'Title', 'Category', 'Amount', 'Method', 'Supplier', 'Reference', 'Recorded by', 'Status']]);
            foreach ($report['expenses'] as $e) {
                $append($exp, [$e->expense_date->toDateString(), $e->title, $e->category ? $e->category->name : '', (float) $e->amount, PaymentMethods::label($e->payment_method), $e->supplier, $e->reference, $e->recorder->name ?? '', $e->status]);
            }

            $pur = $spreadsheet->createSheet()->setTitle('Stock Purchases');
            $pur->fromArray([['Date', 'Product', 'Quantity', 'Unit', 'Unit price', 'Total cost', 'Paid', 'Payment status', 'Supplier', 'Method', 'Reference', 'Recorded by']]);
            foreach ($report['purchases'] as $p) {
                $append($pur, [$p->purchase_date->toDateString(), $p->product_name, (float) $p->quantity, $p->unit, (float) $p->unit_price, (float) $p->total_cost, (float) $p->amount_paid, $p->payment_status, $p->supplier, PaymentMethods::label($p->payment_method), $p->reference, $p->recorder->name ?? '']);
            }

            $spreadsheet->setActiveSheetIndex(0);
            $writer = new Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, $filename . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        return response()->streamDownload(function () use ($report, $business, $from, $to) {
            $out = fopen('php://output', 'w');
            $t = $report['totals'];
            fputcsv($out, ['Financial Report', $business->name]);
            fputcsv($out, ['From', $from->toDateString(), 'To', $to->toDateString()]);
            fputcsv($out, []);
            fputcsv($out, ['Metric', 'Amount']);
            fputcsv($out, ['Revenue (service income)', $t['revenue']]);
            fputcsv($out, ['Operating expenses', $t['operating_expenses']]);
            fputcsv($out, ['Operating profit', $t['operating_profit']]);
            fputcsv($out, ['Stock & product purchases (inventory)', $t['stock_purchases']]);
            fputcsv($out, ['Stock purchases paid', $t['stock_purchases_paid']]);
            fputcsv($out, ['Opening cash', $t['opening']]);
            fputcsv($out, ['Cash received', $t['cash_received']]);
            fputcsv($out, ['Cash spent', $t['cash_spent']]);
            fputcsv($out, ['Net cash movement', $t['net_cash_movement']]);
            fputcsv($out, ['Closing cash', $t['closing']]);
            fputcsv($out, ['Outstanding customer payments', $t['outstanding']]);
            fputcsv($out, []);
            fputcsv($out, ['Performance by period']);
            fputcsv($out, ['Period', 'Revenue', 'Operating expenses', 'Operating profit', 'Stock purchases', 'Stock paid', 'Net cash movement']);
            foreach ($report['series'] as $row) {
                fputcsv($out, [$row['label'], $row['income'], $row['expenses'], $row['profit'], $row['stock'], $row['stock_paid'], $row['net_cash']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Income by service']);
            fputcsv($out, ['Service', 'Income']);
            foreach ($report['by_service'] as $label => $total) {
                fputcsv($out, [$label, $total]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Expenses by category']);
            fputcsv($out, ['Category', 'Expenses']);
            foreach ($report['by_category'] as $label => $total) {
                fputcsv($out, [$label, $total]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Income transactions']);
            fputcsv($out, ['Date & time', 'Service', 'Amount', 'Method', 'Reference', 'Description', 'Recorded by', 'Status']);
            foreach ($report['incomes'] as $tx) {
                fputcsv($out, [$tx->transaction_at->format('Y-m-d H:i'), $tx->service ? $tx->service->name : $tx->service_name, (float) $tx->amount, PaymentMethods::label($tx->payment_method), $tx->reference, $tx->description, $tx->recorder->name ?? '', $tx->status]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Expenses']);
            fputcsv($out, ['Date', 'Title', 'Category', 'Amount', 'Method', 'Supplier', 'Reference', 'Recorded by', 'Status']);
            foreach ($report['expenses'] as $e) {
                fputcsv($out, [$e->expense_date->toDateString(), $e->title, $e->category ? $e->category->name : '', (float) $e->amount, PaymentMethods::label($e->payment_method), $e->supplier, $e->reference, $e->recorder->name ?? '', $e->status]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Stock purchases']);
            fputcsv($out, ['Date', 'Product', 'Quantity', 'Unit price', 'Total cost', 'Paid', 'Payment status', 'Supplier']);
            foreach ($report['purchases'] as $p) {
                fputcsv($out, [$p->purchase_date->toDateString(), $p->product_name, (float) $p->quantity, (float) $p->unit_price, (float) $p->total_cost, (float) $p->amount_paid, $p->payment_status, $p->supplier]);
            }
            fclose($out);
        }, $filename . '.csv', ['Content-Type' => 'text/csv']);
    }
}
