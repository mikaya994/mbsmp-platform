<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report — {{ $business->name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 20px; margin: 0 0 2px; } h2 { font-size: 14px; margin: 18px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .muted { color: #64748b; } table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; } th { background: #f1f5f9; }
        .stats td { border: 0; padding: 4px 0; } .stats { width: 100%; } .stat-grid td { width: 50%; }
    </style>
</head>
<body>
    <h1>{{ $business->name }} — Business Report</h1>
    <div class="muted">Period: {{ $from ? $from->format('M d, Y') : 'All time' }} — {{ $to ? $to->format('M d, Y') : 'Now' }} · Generated {{ now()->format('M d, Y H:i') }}</div>
    <h2>Summary</h2>
    <table>
        <tr><th>Metric</th><th>Value</th><th>Metric</th><th>Value</th></tr>
        <tr><td>Total requests</td><td>{{ $report['total_requests'] }}</td><td>Pending requests</td><td>{{ $report['pending_requests'] }}</td></tr>
        <tr><td>Completed jobs</td><td>{{ $report['completed_jobs'] }}</td><td>Cancelled / rejected</td><td>{{ $report['cancelled_jobs'] }}</td></tr>
        <tr><td>Income</td><td>{{ number_format($report['income'], 2) }}</td><td>Expenses</td><td>{{ number_format($report['expenses'], 2) }}</td></tr>
        <tr><td>Profit</td><td>{{ number_format($report['profit'], 2) }}</td><td>Outstanding</td><td>{{ number_format($report['outstanding'], 2) }}</td></tr>
    </table>
    <h2>Requests by Category</h2>
    <table><tr><th>Category</th><th>Requests</th></tr>@foreach ($report['by_category'] as $label => $total)<tr><td>{{ $label }}</td><td>{{ $total }}</td></tr>@endforeach</table>
    <h2>Requests by Service</h2>
    <table><tr><th>Service</th><th>Requests</th></tr>@foreach ($report['by_service'] as $label => $total)<tr><td>{{ $label }}</td><td>{{ $total }}</td></tr>@endforeach</table>
    <h2>Staff Performance</h2>
    <table><tr><th>Staff</th><th>Total</th><th>Completed</th><th>In progress</th><th>Cancelled</th></tr>@foreach ($report['staff_performance'] as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['completed'] }}</td><td>{{ $row['in_progress'] }}</td><td>{{ $row['cancelled'] }}</td></tr>@endforeach</table>
    <h2>Monthly Performance</h2>
    <table><tr><th>Month</th><th>Income</th><th>Expenses</th><th>Profit</th></tr>@foreach ($report['monthly'] as $row)<tr><td>{{ $row['month'] }}</td><td>{{ number_format($row['income'], 2) }}</td><td>{{ number_format($row['expenses'], 2) }}</td><td>{{ number_format($row['profit'], 2) }}</td></tr>@endforeach</table>
</body>
</html>
