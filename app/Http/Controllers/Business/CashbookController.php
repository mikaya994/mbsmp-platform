<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CashOpening;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAuditLog;
use App\Models\IncomeTransaction;
use App\Models\Service;
use App\Models\StockPurchase;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Support\PaymentMethods;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashbookController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $date = $request->query('date') ? Carbon::parse($request->query('date'))->startOfDay() : now()->startOfDay();
        $filters = [
            'service_id' => $request->query('service_id') ? (int) $request->query('service_id') : null,
            'category_id' => $request->query('category_id') ? (int) $request->query('category_id') : null,
            'method' => $request->query('method') ?: null,
            'staff_id' => $request->query('staff_id') ? (int) $request->query('staff_id') : null,
        ];

        $book = FinanceService::cashbook($businessId, $date, $filters);

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();
        $serviceFilter = $filters['service_id'];
        $categoryFilter = $filters['category_id'];

        $incomes = ($categoryFilter && ! $serviceFilter) ? collect() : FinanceService::incomeQuery($businessId, $dayStart, $dayEnd, $filters)
            ->with(['service', 'recorder'])->orderByDesc('transaction_at')->orderByDesc('id')->get();
        $expenses = ($serviceFilter && ! $categoryFilter) ? collect() : FinanceService::operatingExpenseQuery($businessId, $dayStart, $dayEnd, $filters)
            ->with(['category', 'recorder'])->orderByDesc('id')->get();
        $purchases = ($serviceFilter && ! $categoryFilter) ? collect() : FinanceService::stockPurchaseQuery($businessId, $dayStart, $dayEnd, $filters)
            ->with(['category', 'recorder'])->orderByDesc('id')->get();

        $openingEntry = CashOpening::where('business_id', $businessId)->whereDate('opening_date', $date->toDateString())->first();
        $openings = CashOpening::where('business_id', $businessId)->orderByDesc('opening_date')->limit(10)->get();
        $series = FinanceService::dailySeries($businessId, $date->copy()->subDays(13), $date);
        $services = Service::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'name_sw']);
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();
        $staff = User::where('business_id', $businessId)->whereIn('role', ['business_admin', 'staff'])->orderBy('name')->get(['id', 'name']);

        return view('business.cashbook.index', compact('book', 'date', 'filters', 'incomes', 'expenses', 'purchases', 'openingEntry', 'openings', 'series', 'services', 'categories', 'staff'));
    }

    /** Set (or update) the manual opening cash balance for a date. */
    public function storeOpening(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $request->validate([
            'opening_date' => ['required', 'date'],
            'opening_balance' => ['required', 'numeric', 'min:-99999999', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($businessId, $data, $request) {
            $entry = CashOpening::withoutGlobalScopes()->where('business_id', $businessId)->whereDate('opening_date', Carbon::parse($data['opening_date'])->toDateString())->first();
            $before = $entry ? (float) $entry->opening_balance : null;
            if ($entry) {
                $entry->update(['opening_balance' => $data['opening_balance'], 'note' => $data['note'] ?? null, 'recorded_by' => $request->user()->id]);
            } else {
                $entry = CashOpening::create([
                    'business_id' => $businessId,
                    'opening_date' => Carbon::parse($data['opening_date'])->toDateString(),
                    'opening_balance' => $data['opening_balance'],
                    'note' => $data['note'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]);
            }
            FinancialAuditLog::record($businessId, $entry, 'opening_set', $request->user()->id, ['before' => $before, 'after' => (float) $entry->opening_balance], $data['note'] ?? null);
        });
        ActivityLogger::log('cashbook.opening_set', 'Opening cash balance for ' . $data['opening_date'] . ' set to ' . $data['opening_balance']);

        return redirect()->route('admin.cashbook.index', ['date' => $data['opening_date']])->with('success', __('finance.flash.opening_saved'));
    }
}
