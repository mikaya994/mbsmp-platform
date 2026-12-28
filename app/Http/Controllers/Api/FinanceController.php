<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAuditLog;
use App\Models\IncomeTransaction;
use App\Models\Service;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Support\PaymentMethods;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function summary(Request $request)
    {
        return response()->json(['data' => self::summaryPayload((int) $request->user()->business_id)]);
    }

    /** Income ledger + operating expenses + stock + cashbook figures for today / week / month. */
    public static function summaryPayload(int $businessId): array
    {
        $ranges = [
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
        ];

        $out = [];
        foreach ($ranges as $key => $range) {
            $income = FinanceService::incomeLedger($businessId, $range[0], $range[1]);
            $expenses = FinanceService::operatingExpenses($businessId, $range[0], $range[1]);
            $stock = FinanceService::stockPurchasesTotal($businessId, $range[0], $range[1]);
            $out[$key] = [
                'income' => $income,
                'expenses' => $expenses,
                'stock_purchases' => $stock,
                'profit' => round($income - $expenses, 2),
            ];
        }

        $cash = FinanceService::cashbook($businessId, now());
        $byMethod = [];
        $rows = FinanceService::incomeQuery($businessId, $ranges['month'][0], $ranges['month'][1])
            ->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method');
        foreach ($rows as $method => $total) {
            $byMethod[$method] = round((float) $total, 2);
        }

        return [
            'currency' => BusinessSetting::where('business_id', $businessId)->value('currency') ?: 'TSh',
            'ranges' => $out,
            'outstanding' => round(FinanceService::outstanding($businessId) + FinanceService::stockPurchasesOutstanding($businessId), 2),
            'cashbook' => [
                'date' => $cash['date']->toDateString(),
                'opening' => $cash['opening'],
                'income' => $cash['income'],
                'expenses' => $cash['expenses'],
                'stock_paid' => $cash['stock_paid'],
                'spent' => $cash['spent'],
                'net' => $cash['net'],
                'closing' => $cash['closing'],
            ],
            'income_by_method_month' => (object) $byMethod,
        ];
    }

    public function incomeIndex(Request $request)
    {
        $businessId = (int) $request->user()->business_id;
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();

        $query = IncomeTransaction::with(['service', 'recorder'])
            ->where('business_id', $businessId)
            ->where('transaction_at', '>=', $from)
            ->where('transaction_at', '<=', $to)
            ->when($request->query('method'), fn ($q, $v) => $q->where('payment_method', $v))
            ->when($request->query('service_id'), fn ($q, $v) => $q->where('service_id', (int) $v));

        $page = $query->orderByDesc('transaction_at')->orderByDesc('id')->paginate(20);
        $total = FinanceService::incomeLedger($businessId, $from, $to);

        return response()->json([
            'data' => collect($page->items())->map(fn (IncomeTransaction $t) => self::presentIncome($t))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'period_total' => $total,
                'currency' => BusinessSetting::where('business_id', $businessId)->value('currency') ?: 'TSh',
            ],
        ]);
    }

    public function incomeStore(Request $request)
    {
        $businessId = (int) $request->user()->business_id;
        $data = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'transaction_at' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(PaymentMethods::keys())],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $service = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->findOrFail($data['service_id']);
        $user = $request->user();

        $income = DB::transaction(function () use ($data, $service, $businessId, $user) {
            $income = IncomeTransaction::create([
                'business_id' => $businessId,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'amount' => $data['amount'],
                'transaction_at' => Carbon::parse($data['transaction_at']),
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
                'recorded_by' => $user->id,
                'status' => IncomeTransaction::STATUS_POSTED,
            ]);
            FinancialAuditLog::record($businessId, $income, 'created', $user->id, $income->only(['service_id', 'service_name', 'amount', 'transaction_at', 'payment_method', 'reference', 'description']));

            return $income;
        });
        ActivityLogger::log('income.recorded', 'Income of ' . $income->amount . ' recorded for service "' . $income->service_name . '" (mobile API)', $income);

        return response()->json([
            'message' => __('finance.flash.income_recorded'),
            'data' => self::presentIncome($income->fresh(['service', 'recorder'])),
        ], 201);
    }

    public function expenseIndex(Request $request)
    {
        $businessId = (int) $request->user()->business_id;
        $query = Expense::with(['category', 'recorder'])->where('business_id', $businessId);

        if ($request->query('category_id')) {
            $query->where('expense_category_id', (int) $request->query('category_id'));
        }
        if ($from = $request->query('from')) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('expense_date', '<=', $to);
        }
        if ($request->query('method')) {
            $query->where('payment_method', $request->query('method'));
        }

        $page = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20);
        $total = (float) Expense::where('business_id', $businessId)->where('status', Expense::STATUS_POSTED)
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->sum('amount');

        return response()->json([
            'data' => collect($page->items())->map(fn (Expense $e) => self::presentExpense($e))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'period_total' => round($total, 2),
                'currency' => BusinessSetting::where('business_id', $businessId)->value('currency') ?: 'TSh',
            ],
        ]);
    }

    public function expenseStore(Request $request)
    {
        $businessId = (int) $request->user()->business_id;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'expense_category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'expense_date' => ['required', 'date'],
            'expense_time' => ['nullable', 'date_format:H:i'],
            'payment_method' => ['nullable', Rule::in(PaymentMethods::allKeys())],
            'supplier' => ['nullable', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $expense = DB::transaction(function () use ($data, $businessId, $user, $request) {
            $payload = [
                'business_id' => $businessId,
                'expense_category_id' => $data['expense_category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'expense_time' => $data['expense_time'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'supplier' => $data['supplier'] ?? null,
                'reference' => $data['reference'] ?? null,
                'recorded_by' => $user->id,
                'status' => Expense::STATUS_POSTED,
            ];
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $name = Str::random(24) . '.' . strtolower($file->getClientOriginalExtension() ?: $file->extension());
                $payload['attachment_path'] = $file->storeAs('private/businesses/' . $businessId . '/finance/expenses', $name, 'local');
            }
            $expense = Expense::create($payload);
            FinancialAuditLog::record($businessId, $expense, 'created', $user->id, $expense->only(['title', 'expense_category_id', 'amount', 'expense_date', 'expense_time', 'payment_method', 'supplier', 'reference', 'description']));

            return $expense;
        });
        ActivityLogger::log('expense.recorded', 'Expense "' . $expense->title . '" of ' . $expense->amount . ' recorded (mobile API)', $expense);

        return response()->json([
            'message' => __('finance.flash.expense_recorded'),
            'data' => self::presentExpense($expense->fresh(['category', 'recorder'])),
        ], 201);
    }

    public static function presentIncome(IncomeTransaction $t): array
    {
        return [
            'id' => $t->id,
            'service_id' => $t->service_id,
            'service_name' => $t->service_name ?: ($t->service ? $t->service->name : '—'),
            'amount' => (float) $t->amount,
            'transaction_at' => $t->transaction_at ? $t->transaction_at->toIso8601String() : null,
            'payment_method' => $t->payment_method,
            'payment_method_label' => PaymentMethods::label($t->payment_method),
            'reference' => $t->reference,
            'description' => $t->description,
            'status' => $t->status,
            'recorded_by' => $t->recorder ? $t->recorder->name : null,
        ];
    }

    public static function presentExpense(Expense $e): array
    {
        return [
            'id' => $e->id,
            'title' => $e->title,
            'category_id' => $e->expense_category_id,
            'category_name' => $e->category ? $e->category->localized('name') : null,
            'amount' => (float) $e->amount,
            'expense_date' => $e->expense_date ? $e->expense_date->toDateString() : null,
            'expense_time' => $e->expense_time ? (string) $e->expense_time : null,
            'payment_method' => $e->payment_method,
            'payment_method_label' => PaymentMethods::label($e->payment_method),
            'supplier' => $e->supplier,
            'reference' => $e->reference,
            'description' => $e->description,
            'status' => $e->status,
            'recorded_by' => $e->recorder ? $e->recorder->name : null,
        ];
    }
}
