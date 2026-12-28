<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\FinancialAuditLog;
use App\Models\IncomeTransaction;
use App\Models\Service;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Support\PaymentMethods;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncomeController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        $filters = $this->filters($request);

        $query = IncomeTransaction::with(['service', 'recorder', 'reverser'])
            ->where('business_id', $businessId)
            ->where('transaction_at', '>=', $from)
            ->where('transaction_at', '<=', $to)
            ->when($filters['service_id'], fn ($q, $v) => $q->where('service_id', $v))
            ->when($filters['method'], fn ($q, $v) => $q->where('payment_method', $v))
            ->when($filters['staff_id'], fn ($q, $v) => $q->where('recorded_by', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v));

        $transactions = $query->orderByDesc('transaction_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $total = FinanceService::incomeLedger($businessId, $from, $to, $filters);
        $reversedTotal = round((float) IncomeTransaction::where('business_id', $businessId)
            ->where('status', IncomeTransaction::STATUS_REVERSED)
            ->where('transaction_at', '>=', $from)->where('transaction_at', '<=', $to)
            ->when($filters['service_id'], fn ($q, $v) => $q->where('service_id', $v))
            ->sum('amount'), 2);
        $byMethod = [];
        foreach (FinanceService::incomeQuery($businessId, $from, $to, $filters)->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method') as $method => $sum) {
            $byMethod[$method] = round((float) $sum, 2);
        }
        $services = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'name_sw']);
        $staff = User::where('business_id', $businessId)->whereIn('role', ['business_admin', 'staff'])->orderBy('name')->get(['id', 'name']);

        return view('business.income.index', compact('transactions', 'total', 'reversedTotal', 'byMethod', 'services', 'staff', 'filters', 'from', 'to'));
    }

    public function create(Request $request)
    {
        $businessId = $request->user()->business_id;
        $services = $this->services($businessId);
        $income = new IncomeTransaction(['transaction_at' => now(), 'payment_method' => 'cash']);

        return view('business.income.form', compact('services', 'income'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId);
        $service = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->findOrFail($data['service_id']);

        $income = DB::transaction(function () use ($data, $service, $businessId, $request) {
            $income = IncomeTransaction::create([
                'business_id' => $businessId,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'amount' => $data['amount'],
                'transaction_at' => Carbon::parse($data['transaction_at']),
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
                'recorded_by' => $request->user()->id,
                'status' => IncomeTransaction::STATUS_POSTED,
            ]);
            FinancialAuditLog::record($businessId, $income, 'created', $request->user()->id, $income->only(['service_id', 'service_name', 'amount', 'transaction_at', 'payment_method', 'reference', 'description']));

            return $income;
        });
        ActivityLogger::log('income.recorded', 'Income of ' . $income->amount . ' recorded for service "' . $income->service_name . '"', $income);

        return redirect()->route('admin.income.index')->with('success', __('finance.flash.income_recorded'));
    }

    public function edit(Request $request, IncomeTransaction $income)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $income->business_id === (int) $businessId, 404);
        if ($income->isReversed()) {
            return redirect()->route('admin.income.index')->with('warning', __('finance.flash.reversed_locked'));
        }
        $services = $this->services($businessId);

        return view('business.income.form', compact('services', 'income'));
    }

    public function update(Request $request, IncomeTransaction $income)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $income->business_id === (int) $businessId, 404);
        if ($income->isReversed()) {
            return back()->with('warning', __('finance.flash.reversed_locked'));
        }
        $data = $this->validated($request, $businessId);
        $service = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->findOrFail($data['service_id']);
        $before = $income->only(['service_id', 'service_name', 'amount', 'transaction_at', 'payment_method', 'reference', 'description']);

        DB::transaction(function () use ($income, $data, $service, $businessId, $request, $before) {
            $income->update([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'amount' => $data['amount'],
                'transaction_at' => Carbon::parse($data['transaction_at']),
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
            ]);
            FinancialAuditLog::record($businessId, $income, 'updated', $request->user()->id, [
                'before' => $this->serializable($before),
                'after' => $this->serializable($income->only(['service_id', 'service_name', 'amount', 'transaction_at', 'payment_method', 'reference', 'description'])),
            ]);
        });
        ActivityLogger::log('income.updated', 'Income #' . $income->id . ' updated', $income);

        return redirect()->route('admin.income.index')->with('success', __('finance.flash.income_updated'));
    }

    public function reverse(Request $request, IncomeTransaction $income)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $income->business_id === (int) $businessId, 404);
        $data = $request->validate(['reversal_reason' => ['nullable', 'string', 'max:255']]);
        if ($income->isReversed()) {
            return back()->with('warning', __('finance.flash.already_reversed'));
        }

        DB::transaction(function () use ($income, $businessId, $request, $data) {
            $income->update([
                'status' => IncomeTransaction::STATUS_REVERSED,
                'reversed_at' => now(),
                'reversed_by' => $request->user()->id,
                'reversal_reason' => $data['reversal_reason'] ?? null,
            ]);
            FinancialAuditLog::record($businessId, $income, 'reversed', $request->user()->id, [
                'amount' => (float) $income->amount,
                'service_name' => $income->service_name,
                'transaction_at' => $income->transaction_at ? $income->transaction_at->toDateTimeString() : null,
            ], $data['reversal_reason'] ?? null);
        });
        ActivityLogger::log('income.reversed', 'Income #' . $income->id . ' reversed (' . $income->amount . ')', $income);

        return back()->with('success', __('finance.flash.income_reversed'));
    }

    private function services(int $businessId)
    {
        return Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get();
    }

    private function filters(Request $request): array
    {
        return [
            'service_id' => $request->query('service_id') ? (int) $request->query('service_id') : null,
            'method' => $request->query('method') ?: null,
            'staff_id' => $request->query('staff_id') ? (int) $request->query('staff_id') : null,
        ];
    }

    private function validated(Request $request, int $businessId): array
    {
        return $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'transaction_at' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(PaymentMethods::keys())],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function serializable(array $data): array
    {
        if (isset($data['transaction_at']) && $data['transaction_at'] instanceof \DateTimeInterface) {
            $data['transaction_at'] = $data['transaction_at']->format('Y-m-d H:i:s');
        }

        return $data;
    }
}
