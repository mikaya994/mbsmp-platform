<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CashOpening;
use App\Models\Expense;
use App\Models\IncomeTransaction;
use App\Models\Job;
use App\Models\Payment;
use App\Models\StockPurchase;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceService
{
    /** Income totals from confirmed/active payments within an optional date range. */
    public static function income(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        $query = Payment::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->whereIn('status', ['paid', 'partially_paid']);

        if ($from) {
            $query->whereDate('payment_date', '>=', $from->toDateString());
        }
        if ($to) {
            $query->whereDate('payment_date', '<=', $to->toDateString());
        }
        if (! empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }
        if (! empty($filters['job_id'])) {
            $query->where('job_id', $filters['job_id']);
        }

        return (float) $query->sum('amount_paid');
    }

    public static function expenses(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        $query = Expense::withoutGlobalScopes()->where('business_id', $businessId);
        if ($from) {
            $query->whereDate('expense_date', '>=', $from->toDateString());
        }
        if ($to) {
            $query->whereDate('expense_date', '<=', $to->toDateString());
        }
        if (! empty($filters['expense_category_id'])) {
            $query->where('expense_category_id', $filters['expense_category_id']);
        }

        return (float) $query->sum('amount');
    }

    public static function outstanding(int $businessId): float
    {
        $jobs = Job::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereNotNull('price')
            ->where('price', '>', 0)
            ->get();

        $total = 0.0;
        foreach ($jobs as $job) {
            $job->setRelation('payments', $job->payments()->get());
            $total += $job->balanceDue();
        }

        return round($total, 2);
    }

    /** Daily / weekly / monthly income, expenses and profit for a business. */
    public static function summary(int $businessId): array
    {
        $today = now()->startOfDay();

        return [
            'today' => [
                'label' => 'Today',
                'income' => self::income($businessId, $today->copy(), $today->copy()),
                'expenses' => self::expenses($businessId, $today->copy(), $today->copy()),
            ],
            'week' => [
                'label' => 'This Week',
                'income' => self::income($businessId, now()->startOfWeek(), now()->endOfWeek()),
                'expenses' => self::expenses($businessId, now()->startOfWeek(), now()->endOfWeek()),
            ],
            'month' => [
                'label' => 'This Month',
                'income' => self::income($businessId, now()->startOfMonth(), now()->endOfMonth()),
                'expenses' => self::expenses($businessId, now()->startOfMonth(), now()->endOfMonth()),
            ],
            'outstanding' => self::outstanding($businessId),
        ];
    }

    /** Monthly series for the last N months: [ ['month' => 'Dec 2026', 'income' => 100, 'expenses' => 50, 'profit' => 50], ... ] */
    public static function monthlySeries(int $businessId, int $months = 12): array
    {
        $series = [];
        $cursor = now()->startOfMonth()->subMonths($months - 1);

        for ($i = 0; $i < $months; $i++) {
            $start = $cursor->copy()->startOfMonth();
            $end = $cursor->copy()->endOfMonth();
            $income = self::income($businessId, $start, $end);
            $expenses = self::expenses($businessId, $start, $end);
            $series[] = [
                'month' => $start->format('M Y'),
                'income' => round($income, 2),
                'expenses' => round($expenses, 2),
                'profit' => round($income - $expenses, 2),
            ];
            $cursor->addMonth();
        }


        return $series;
    }

    /* ======================================================================
     |  Daily income ledger, expenses, stock purchases, cashbook & reports
     * ==================================================================== */

    public static function incomeQuery(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = [])
    {
        $query = IncomeTransaction::query()
            ->where('business_id', $businessId)
            ->where('status', IncomeTransaction::STATUS_POSTED);
        if ($from) {
            $query->where('transaction_at', '>=', $from->copy()->startOfDay());
        }
        if ($to) {
            $query->where('transaction_at', '<=', $to->copy()->endOfDay());
        }
        if (! empty($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }
        if (! empty($filters['method'])) {
            $query->where('payment_method', $filters['method']);
        }
        if (! empty($filters['staff_id'])) {
            $query->where('recorded_by', (int) $filters['staff_id']);
        }

        return $query;
    }

    /** Total service income received (posted transactions only). */
    public static function incomeLedger(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        return round((float) self::incomeQuery($businessId, $from, $to, $filters)->sum('amount'), 2);
    }

    public static function operatingExpenseQuery(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = [])
    {
        $query = Expense::query()
            ->where('business_id', $businessId)
            ->where('status', Expense::STATUS_POSTED);
        if ($from) {
            $query->whereDate('expense_date', '>=', $from->toDateString());
        }
        if ($to) {
            $query->whereDate('expense_date', '<=', $to->toDateString());
        }
        if (! empty($filters['category_id'])) {
            $query->where('expense_category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['method'])) {
            $query->where('payment_method', $filters['method']);
        }
        if (! empty($filters['staff_id'])) {
            $query->where('recorded_by', (int) $filters['staff_id']);
        }

        return $query;
    }

    /** Total operating expenses recorded (posted only, excludes stock purchases). */
    public static function operatingExpenses(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        return round((float) self::operatingExpenseQuery($businessId, $from, $to, $filters)->sum('amount'), 2);
    }

    public static function stockPurchaseQuery(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = [])
    {
        $query = StockPurchase::query()
            ->where('business_id', $businessId)
            ->where('status', StockPurchase::STATUS_POSTED);
        if ($from) {
            $query->whereDate('purchase_date', '>=', $from->toDateString());
        }
        if ($to) {
            $query->whereDate('purchase_date', '<=', $to->toDateString());
        }
        if (! empty($filters['category_id'])) {
            $query->where('expense_category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['method'])) {
            $query->where('payment_method', $filters['method']);
        }
        if (! empty($filters['staff_id'])) {
            $query->where('recorded_by', (int) $filters['staff_id']);
        }

        return $query;
    }

    /** Total cost of stock/product purchases in a period (inventory purchases, not COGS). */
    public static function stockPurchasesTotal(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        return round((float) self::stockPurchaseQuery($businessId, $from, $to, $filters)->sum('total_cost'), 2);
    }

    /** Cash actually paid out for stock/product purchases in a period. */
    public static function stockPurchasesPaid(int $businessId, ?Carbon $from = null, ?Carbon $to = null, array $filters = []): float
    {
        return round((float) self::stockPurchaseQuery($businessId, $from, $to, $filters)->sum('amount_paid'), 2);
    }

    public static function stockPurchasesOutstanding(int $businessId): float
    {
        $row = StockPurchase::query()
            ->where('business_id', $businessId)
            ->where('status', StockPurchase::STATUS_POSTED)
            ->selectRaw('COALESCE(SUM(total_cost), 0) as total_cost, COALESCE(SUM(amount_paid), 0) as amount_paid')
            ->first();

        return round(max(0, (float) ($row->total_cost ?? 0) - (float) ($row->amount_paid ?? 0)), 2);
    }

    /**
     * Opening cash for a date = the latest manual opening balance on/before that
     * date plus every cash movement recorded after it up to the day before.
     * Without a manual opening the business starts from zero.
     */
    public static function openingBalance(int $businessId, Carbon $date): float
    {
        $date = $date->copy()->startOfDay();
        $opening = CashOpening::query()
            ->where('business_id', $businessId)
            ->whereDate('opening_date', '<=', $date->toDateString())
            ->orderByDesc('opening_date')
            ->first();

        $base = $opening ? (float) $opening->opening_balance : 0.0;
        $from = $opening ? $opening->opening_date->copy()->startOfDay() : null;
        $to = $date->copy()->subDay();

        if ($to->startOfDay()->lt($date) && ($from === null || $from->lte($to))) {
            $received = self::incomeLedger($businessId, $from, $to);
            $spent = self::operatingExpenses($businessId, $from, $to) + self::stockPurchasesPaid($businessId, $from, $to);

            return round($base + $received - $spent, 2);
        }

        return round($base, 2);
    }

    /**
     * Daily cashbook figures.
     * Net Cash Movement = Total Money Received - Total Money Spent (expenses + stock paid).
     * Closing Cash Balance = Opening Cash Balance + Net Cash Movement.
     */
    public static function cashbook(int $businessId, Carbon $date, array $filters = []): array
    {
        $date = $date->copy()->startOfDay();
        $from = $date->copy();
        $to = $date->copy()->endOfDay();

        $serviceFilter = ! empty($filters['service_id']);
        $categoryFilter = ! empty($filters['category_id']);
        $includeIncome = ! ($categoryFilter && ! $serviceFilter);
        $includeCosts = ! ($serviceFilter && ! $categoryFilter);

        $opening = self::openingBalance($businessId, $date);
        $income = $includeIncome ? self::incomeLedger($businessId, $from, $to, $filters) : 0.0;
        $expenses = $includeCosts ? self::operatingExpenses($businessId, $from, $to, $filters) : 0.0;
        $stockPaid = $includeCosts ? self::stockPurchasesPaid($businessId, $from, $to, $filters) : 0.0;
        $spent = round($expenses + $stockPaid, 2);
        $net = round($income - $spent, 2);

        return [
            'date' => $date,
            'filters' => $filters,
            'opening' => $opening,
            'income' => round($income, 2),
            'expenses' => round($expenses, 2),
            'stock_paid' => round($stockPaid, 2),
            'spent' => $spent,
            'net' => $net,
            'closing' => round($opening + $net, 2),
            'outstanding' => round(self::outstanding($businessId) + self::stockPurchasesOutstanding($businessId), 2),
        ];
    }

    /** Running daily cash series (capped at 92 days) for the cashbook chart. */
    public static function dailySeries(int $businessId, Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 92) {
            $from = $to->copy()->subDays(92);
        }
        $series = [];
        $cursor = $from->copy();
        $running = self::openingBalance($businessId, $from);
        while ($cursor->lte($to)) {
            $income = self::incomeLedger($businessId, $cursor, $cursor);
            $spent = self::operatingExpenses($businessId, $cursor, $cursor) + self::stockPurchasesPaid($businessId, $cursor, $cursor);
            $net = round($income - $spent, 2);
            $running = round($running + $net, 2);
            $series[] = [
                'date' => $cursor->toDateString(),
                'label' => $cursor->format('d M'),
                'income' => $income,
                'expenses' => round($spent, 2),
                'net' => $net,
                'closing' => $running,
            ];
            $cursor->addDay();
        }

        return $series;
    }

    /**
     * Full financial report for a date range with period grouping.
     * Revenue and profit are kept separate from stock purchases: inventory
     * purchases are shown as their own line (not COGS) so accounting profit is
     * Revenue - Operating expenses; cash movement includes stock amounts paid.
     */
    public static function financialReport(int $businessId, Carbon $from, Carbon $to, string $period = 'monthly', array $filters = []): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        $period = in_array($period, ['daily', 'weekly', 'monthly', 'annual'], true) ? $period : 'monthly';

        $serviceFilter = ! empty($filters['service_id']);
        $categoryFilter = ! empty($filters['category_id']);
        $includeIncome = ! ($categoryFilter && ! $serviceFilter);
        $includeCosts = ! ($serviceFilter && ! $categoryFilter);

        $incomes = $includeIncome
            ? self::incomeQuery($businessId, $from, $to, $filters)->with(['service', 'recorder'])->orderBy('transaction_at')->get()
            : collect();
        $expenses = $includeCosts
            ? self::operatingExpenseQuery($businessId, $from, $to, $filters)->with(['category', 'recorder'])->orderBy('expense_date')->get()
            : collect();
        $purchases = $includeCosts
            ? self::stockPurchaseQuery($businessId, $from, $to, $filters)->with(['category', 'recorder'])->orderBy('purchase_date')->get()
            : collect();

        $revenue = round((float) $incomes->sum('amount'), 2);
        $operatingExpenses = round((float) $expenses->sum('amount'), 2);
        $stockTotal = round((float) $purchases->sum('total_cost'), 2);
        $stockPaid = round((float) $purchases->sum('amount_paid'), 2);
        $cashSpent = round($operatingExpenses + $stockPaid, 2);
        $netCash = round($revenue - $cashSpent, 2);
        $opening = self::openingBalance($businessId, $from);

        $keyFor = function (Carbon $d) use ($period) {
            switch ($period) {
                case 'daily':
                    return $d->format('Y-m-d');
                case 'weekly':
                    return $d->copy()->startOfWeek()->format('Y-m-d');
                case 'annual':
                    return $d->format('Y');
                default:
                    return $d->format('Y-m');
            }
        };
        $labelFor = function (string $key) use ($period) {
            if ($period === 'daily') {
                return Carbon::createFromFormat('Y-m-d', $key)->format('d M');
            }
            if ($period === 'weekly') {
                return __('finance.period.week_of') . ' ' . Carbon::createFromFormat('Y-m-d', $key)->format('d M Y');
            }
            if ($period === 'annual') {
                return $key;
            }

            return Carbon::createFromFormat('Y-m-d', $key . '-01')->format('M Y');
        };

        // Continuous, ordered timeline for the selected period.
        $buckets = [];
        $cursor = $period === 'weekly' ? $from->copy()->startOfWeek() : ($period === 'monthly' ? $from->copy()->startOfMonth() : ($period === 'annual' ? $from->copy()->startOfYear() : $from->copy()));
        $guard = 0;
        while ($cursor->lte($to) && $guard++ < 600) {
            $key = $keyFor($cursor);
            $buckets[$key] = ['key' => $key, 'label' => $labelFor($key), 'income' => 0.0, 'expenses' => 0.0, 'stock' => 0.0, 'stock_paid' => 0.0];
            if ($period === 'daily') {
                $cursor->addDay();
            } elseif ($period === 'weekly') {
                $cursor->addWeek();
            } elseif ($period === 'monthly') {
                $cursor->addMonthNoOverflow()->startOfMonth();
            } else {
                $cursor->addYear();
            }
        }

        $byService = [];
        $byCategory = [];
        $incomeByMethod = [];
        $expenseByMethod = [];
        $byStaff = [];
        $unknown = __('finance.reports.unknown_staff');

        foreach ($incomes as $tx) {
            $key = $keyFor($tx->transaction_at->copy());
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'label' => $labelFor($key), 'income' => 0.0, 'expenses' => 0.0, 'stock' => 0.0, 'stock_paid' => 0.0];
            }
            $amount = (float) $tx->amount;
            $buckets[$key]['income'] += $amount;
            $serviceName = $tx->service ? $tx->service->localized('name') : ($tx->service_name ?: __('finance.reports.no_service'));
            $byService[$serviceName] = round(($byService[$serviceName] ?? 0) + $amount, 2);
            $method = $tx->payment_method ?: 'other';
            $incomeByMethod[$method] = round(($incomeByMethod[$method] ?? 0) + $amount, 2);
            $staff = $tx->recorder->name ?? $unknown;
            $byStaff[$staff]['income'] = round(($byStaff[$staff]['income'] ?? 0) + $amount, 2);
            $byStaff[$staff]['expenses'] = $byStaff[$staff]['expenses'] ?? 0.0;
        }

        foreach ($expenses as $expense) {
            $key = $keyFor($expense->expense_date->copy());
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'label' => $labelFor($key), 'income' => 0.0, 'expenses' => 0.0, 'stock' => 0.0, 'stock_paid' => 0.0];
            }
            $amount = (float) $expense->amount;
            $buckets[$key]['expenses'] += $amount;
            $cat = $expense->category ? $expense->category->localized('name') : __('finance.reports.uncategorized');
            $byCategory[$cat] = round(($byCategory[$cat] ?? 0) + $amount, 2);
            $method = $expense->payment_method ?: 'other';
            $expenseByMethod[$method] = round(($expenseByMethod[$method] ?? 0) + $amount, 2);
            $staff = $expense->recorder->name ?? $unknown;
            $byStaff[$staff]['expenses'] = round(($byStaff[$staff]['expenses'] ?? 0) + $amount, 2);
            $byStaff[$staff]['income'] = $byStaff[$staff]['income'] ?? 0.0;
        }

        foreach ($purchases as $purchase) {
            $key = $keyFor($purchase->purchase_date->copy());
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'label' => $labelFor($key), 'income' => 0.0, 'expenses' => 0.0, 'stock' => 0.0, 'stock_paid' => 0.0];
            }
            $buckets[$key]['stock'] += (float) $purchase->total_cost;
            $buckets[$key]['stock_paid'] += (float) $purchase->amount_paid;
            $staff = $purchase->recorder->name ?? $unknown;
            $byStaff[$staff]['expenses'] = round(($byStaff[$staff]['expenses'] ?? 0) + (float) $purchase->amount_paid, 2);
            $byStaff[$staff]['income'] = $byStaff[$staff]['income'] ?? 0.0;
        }

        ksort($buckets);
        $series = [];
        foreach ($buckets as $row) {
            $row['income'] = round($row['income'], 2);
            $row['expenses'] = round($row['expenses'], 2);
            $row['stock'] = round($row['stock'], 2);
            $row['stock_paid'] = round($row['stock_paid'], 2);
            $row['profit'] = round($row['income'] - $row['expenses'], 2);
            $row['net_cash'] = round($row['income'] - $row['expenses'] - $row['stock_paid'], 2);
            $series[] = $row;
        }

        arsort($byService);
        arsort($byCategory);
        arsort($incomeByMethod);
        arsort($expenseByMethod);

        return [
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'filters' => $filters,
            'totals' => [
                'revenue' => $revenue,
                'operating_expenses' => $operatingExpenses,
                'operating_profit' => round($revenue - $operatingExpenses, 2),
                'stock_purchases' => $stockTotal,
                'stock_purchases_paid' => $stockPaid,
                'stock_purchases_outstanding' => round(max(0, $stockTotal - $stockPaid), 2),
                'cash_received' => $revenue,
                'cash_spent' => $cashSpent,
                'net_cash_movement' => $netCash,
                'opening' => $opening,
                'closing' => round($opening + $netCash, 2),
                'outstanding' => round(self::outstanding($businessId) + self::stockPurchasesOutstanding($businessId), 2),
            ],
            'series' => $series,
            'by_service' => $byService,
            'by_category' => $byCategory,
            'income_by_method' => $incomeByMethod,
            'expense_by_method' => $expenseByMethod,
            'by_staff' => $byStaff,
            'incomes' => $incomes,
            'expenses' => $expenses,
            'purchases' => $purchases,
        ];
    }
}
