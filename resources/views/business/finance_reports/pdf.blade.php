<!DOCTYPE html>
<html lang="{{ \App\Support\Locale::current() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('finance.reports.title') }} — {{ $business->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        p.meta { color: #475569; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #f1f5f9; }
        td.num, th.num { text-align: right; }
        .muted { color: #64748b; font-size: 10px; }
    </style>
</head>
<body>
    <h1>{{ $business->name }}</h1>
    <p class="meta">{{ __('finance.reports.title') }} · {{ ucfirst(__('finance.period.' . $period)) }} · {{ $from->toDateString() }} — {{ $to->toDateString() }} · {{ $generatedBy }}</p>

    <h2>{{ __('finance.reports.description') }}</h2>
    <table>
        <tr><th>{{ __('finance.reports.revenue') }}</th><td class="num">{{ $business->settings->currency }} {{ number_format($report['totals']['revenue'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.operating_expenses') }}</th><td class="num">{{ number_format($report['totals']['operating_expenses'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.operating_profit') }}</th><td class="num">{{ number_format($report['totals']['operating_profit'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.stock_purchases') }}</th><td class="num">{{ number_format($report['totals']['stock_purchases'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.stock_paid') }}</th><td class="num">{{ number_format($report['totals']['stock_purchases_paid'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.stock_outstanding') }}</th><td class="num">{{ number_format($report['totals']['stock_purchases_outstanding'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.cash_opening') }}</th><td class="num">{{ number_format($report['totals']['opening'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.cash_received') }}</th><td class="num">{{ number_format($report['totals']['cash_received'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.cash_spent') }}</th><td class="num">{{ number_format($report['totals']['cash_spent'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.cash_net') }}</th><td class="num">{{ number_format($report['totals']['net_cash_movement'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.cash_closing') }}</th><td class="num">{{ number_format($report['totals']['closing'], 2) }}</td></tr>
        <tr><th>{{ __('finance.reports.outstanding') }}</th><td class="num">{{ number_format($report['totals']['outstanding'], 2) }}</td></tr>
    </table>
    <p class="muted">{{ __('finance.reports.profit_note') }}</p>

    <h2>{{ __('finance.reports.by_period') }}</h2>
    <table>
        <thead><tr><th>{{ __('finance.reports.period_col') }}</th><th class="num">{{ __('finance.reports.income_col') }}</th><th class="num">{{ __('finance.reports.expense_col') }}</th><th class="num">{{ __('finance.reports.profit_col') }}</th><th class="num">{{ __('finance.reports.stock_col') }}</th><th class="num">{{ __('finance.reports.net_cash_col') }}</th></tr></thead>
        <tbody>
        @forelse ($report['series'] as $row)
            <tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['income'], 2) }}</td><td class="num">{{ number_format($row['expenses'], 2) }}</td><td class="num">{{ number_format($row['profit'], 2) }}</td><td class="num">{{ number_format($row['stock'], 2) }}</td><td class="num">{{ number_format($row['net_cash'], 2) }}</td></tr>
        @empty
            <tr><td colspan="6">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.by_service') }}</h2>
    <table>
        <thead><tr><th>{{ __('app.common.service') }}</th><th class="num">{{ __('finance.reports.income_col') }}</th></tr></thead>
        <tbody>
        @forelse ($report['by_service'] as $name => $total)
            <tr><td>{{ $name }}</td><td class="num">{{ number_format($total, 2) }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.by_category') }}</h2>
    <table>
        <thead><tr><th>{{ __('app.common.category') }}</th><th class="num">{{ __('finance.reports.expenses_col') }}</th></tr></thead>
        <tbody>
        @forelse ($report['by_category'] as $name => $total)
            <tr><td>{{ $name }}</td><td class="num">{{ number_format($total, 2) }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.by_method') }}</h2>
    <table>
        <thead><tr><th>{{ __('app.common.method') }}</th><th class="num">{{ __('finance.reports.income_col') }}</th><th class="num">{{ __('finance.reports.expenses_col') }}</th></tr></thead>
        <tbody>
        @php $methods = array_unique(array_merge(array_keys($report['income_by_method']), array_keys($report['expense_by_method']))); @endphp
        @forelse ($methods as $m)
            <tr><td>{{ \App\Support\PaymentMethods::label($m) }}</td><td class="num">{{ number_format($report['income_by_method'][$m] ?? 0, 2) }}</td><td class="num">{{ number_format($report['expense_by_method'][$m] ?? 0, 2) }}</td></tr>
        @empty
            <tr><td colspan="3">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.stock_tx') }}</h2>
    <table>
        <thead><tr><th>{{ __('finance.purchases.purchase_date') }}</th><th>{{ __('finance.purchases.product') }}</th><th class="num">{{ __('finance.purchases.total_cost') }}</th><th class="num">{{ __('finance.purchases.paid') }}</th><th>{{ __('finance.purchases.payment_status') }}</th></tr></thead>
        <tbody>
        @forelse ($report['purchases'] as $p)
            <tr><td>{{ $p->purchase_date->toDateString() }}</td><td>{{ $p->product_name }}</td><td class="num">{{ number_format((float) $p->total_cost, 2) }}</td><td class="num">{{ number_format((float) $p->amount_paid, 2) }}</td><td>{{ $p->paymentStatusLabel() }}</td></tr>
        @empty
            <tr><td colspan="5">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.expense_tx') }}</h2>
    <table>
        <thead><tr><th>{{ __('app.common.date') }}</th><th>{{ __('app.common.description') }}</th><th>{{ __('app.common.category') }}</th><th class="num">{{ __('app.common.amount') }}</th><th>{{ __('app.common.method') }}</th></tr></thead>
        <tbody>
        @forelse ($report['expenses'] as $e)
            <tr><td>{{ $e->expense_date->toDateString() }}</td><td>{{ $e->title }}</td><td>{{ $e->category ? $e->category->localized('name') : __('finance.reports.uncategorized') }}</td><td class="num">{{ number_format((float) $e->amount, 2) }}</td><td>{{ \App\Support\PaymentMethods::label($e->payment_method) }}</td></tr>
        @empty
            <tr><td colspan="5">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('finance.reports.income_tx') }}</h2>
    <table>
        <thead><tr><th>{{ __('finance.income.received_at') }}</th><th>{{ __('app.common.service') }}</th><th class="num">{{ __('app.common.amount') }}</th><th>{{ __('app.common.method') }}</th></tr></thead>
        <tbody>
        @forelse ($report['incomes'] as $tx)
            <tr><td>{{ $tx->transaction_at->format('Y-m-d H:i') }}</td><td>{{ $tx->service ? $tx->service->localized('name') : $tx->service_name }}</td><td class="num">{{ number_format((float) $tx->amount, 2) }}</td><td>{{ \App\Support\PaymentMethods::label($tx->payment_method) }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('finance.reports.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
