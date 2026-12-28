<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Job;
use App\Models\Payment;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfMonth();
        $method = $request->query('method');
        $staffId = $request->query('staff_id');

        $paymentsQuery = Payment::where('business_id', $businessId)->whereIn('status', ['paid', 'partially_paid'])
            ->whereDate('payment_date', '>=', $from->toDateString())->whereDate('payment_date', '<=', $to->toDateString())
            ->when($method, fn ($q) => $q->where('method', $method))
            ->when($staffId, fn ($q) => $q->where('recorded_by', $staffId));
        $income = (float) (clone $paymentsQuery)->sum('amount_paid');

        $expensesQuery = Expense::where('expenses.business_id', $businessId)
            ->whereDate('expenses.expense_date', '>=', $from->toDateString())->whereDate('expenses.expense_date', '<=', $to->toDateString())
            ->when($staffId, fn ($q) => $q->where('expenses.recorded_by', $staffId));
        $expenses = (float) (clone $expensesQuery)->sum('amount');

        $byMethod = (clone $paymentsQuery)->selectRaw('method, SUM(amount_paid) as total')->groupBy('method')->pluck('total', 'method')->all();
        $byExpenseCategory = (clone $expensesQuery)->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->selectRaw("COALESCE(expense_categories.name, 'Uncategorized') as name, SUM(expenses.amount) as total")
            ->groupBy('name')->pluck('total', 'name')->all();

        $summary = FinanceService::summary($businessId);
        $monthly = FinanceService::monthlySeries($businessId, 12);
        $outstandingJobs = Job::with(['submission', 'assignee'])->whereNotIn('status', ['cancelled', 'rejected'])->where('price', '>', 0)->get()
            ->map(function ($job) {
                $job->setRelation('payments', $job->payments()->get());
                $job->computed_balance = $job->balanceDue();
                $job->computed_paid = $job->paidTotal();

                return $job;
            })
            ->filter(fn ($job) => $job->computed_balance > 0.009)
            ->values();
        $staff = \App\Models\User::where('business_id', $businessId)->whereIn('role', ['business_admin', 'staff'])->orderBy('name')->get(['id', 'name']);

        return view('business.finance.index', compact('summary', 'monthly', 'income', 'expenses', 'byMethod', 'byExpenseCategory', 'outstandingJobs', 'from', 'to', 'method', 'staffId', 'staff'));
    }
}
