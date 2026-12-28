<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAuditLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = Expense::with(['category', 'recorder', 'reverser'])
            ->where('business_id', $businessId)
            ->orderByDesc('expense_date')
            ->orderByDesc('id');
        if ($categoryId = $request->query('category_id')) {
            $query->where('expense_category_id', $categoryId);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('expense_date', '<=', $to);
        }
        if ($method = $request->query('method')) {
            $query->where('payment_method', $method);
        }
        if ($staffId = $request->query('staff_id')) {
            $query->where('recorded_by', (int) $staffId);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where('title', 'like', "%{$q}%");
        }
        $total = (float) (clone $query)->where('status', Expense::STATUS_POSTED)->sum('amount');
        $expenses = $query->paginate(15)->withQueryString();
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();
        $staff = User::where('business_id', $businessId)->whereIn('role', ['business_admin', 'staff'])->orderBy('name')->get(['id', 'name']);
        $canApprove = $request->user()->hasPermission('finance.approve');

        return view('business.expenses.index', compact('expenses', 'categories', 'total', 'staff', 'canApprove'));
    }

    public function create(Request $request)
    {
        $categories = ExpenseCategory::where('business_id', $request->user()->business_id)->orderBy('name')->get();
        $expense = new Expense(['expense_date' => now()->toDateString(), 'payment_method' => 'cash']);

        return view('business.expenses.form', compact('categories', 'expense'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId);
        $expense = DB::transaction(function () use ($data, $businessId, $request) {
            $expense = Expense::create($this->payload($data, $request) + [
                'business_id' => $businessId,
                'recorded_by' => $request->user()->id,
                'status' => Expense::STATUS_POSTED,
            ]);
            FinancialAuditLog::record($businessId, $expense, 'created', $request->user()->id, $expense->only(['title', 'expense_category_id', 'amount', 'expense_date', 'expense_time', 'payment_method', 'supplier', 'reference', 'description']));

            return $expense;
        });
        ActivityLogger::log('expense.recorded', 'Expense "' . $expense->title . '" of ' . $expense->amount . ' recorded', $expense);

        return redirect()->route('admin.expenses.index')->with('success', __('finance.flash.expense_recorded'));
    }

    public function edit(Request $request, Expense $expense)
    {
        abort_unless((int) $expense->business_id === (int) $request->user()->business_id, 404);
        if ($expense->isReversed()) {
            return redirect()->route('admin.expenses.index')->with('warning', __('finance.flash.reversed_locked'));
        }
        $categories = ExpenseCategory::where('business_id', $request->user()->business_id)->orderBy('name')->get();

        return view('business.expenses.form', compact('categories', 'expense'));
    }

    public function update(Request $request, Expense $expense)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $expense->business_id === (int) $businessId, 404);
        if ($expense->isReversed()) {
            return back()->with('warning', __('finance.flash.reversed_locked'));
        }
        $data = $this->validated($request, $businessId);
        $before = $expense->only(['title', 'expense_category_id', 'amount', 'expense_date', 'expense_time', 'payment_method', 'supplier', 'reference', 'description']);

        DB::transaction(function () use ($expense, $data, $request, $businessId, $before) {
            $payload = $this->payload($data, $request);
            if ($request->boolean('remove_attachment') && $expense->attachment_path) {
                Storage::disk('local')->delete($expense->attachment_path);
                $payload['attachment_path'] = null;
            }
            $expense->update($payload);
            FinancialAuditLog::record($businessId, $expense, 'updated', $request->user()->id, [
                'before' => $before,
                'after' => $expense->only(['title', 'expense_category_id', 'amount', 'expense_date', 'expense_time', 'payment_method', 'supplier', 'reference', 'description']),
            ]);
        });
        ActivityLogger::log('expense.updated', 'Expense "' . $expense->title . '" updated', $expense);

        return redirect()->route('admin.expenses.index')->with('success', __('finance.flash.expense_updated'));
    }

    /** Reverse (void) an expense without deleting history. */
    public function reverse(Request $request, Expense $expense)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $expense->business_id === (int) $businessId, 404);
        $data = $request->validate(['reversal_reason' => ['nullable', 'string', 'max:255']]);
        if ($expense->isReversed()) {
            return back()->with('warning', __('finance.flash.already_reversed'));
        }

        DB::transaction(function () use ($expense, $businessId, $request, $data) {
            $expense->update([
                'status' => Expense::STATUS_REVERSED,
                'reversed_at' => now(),
                'reversed_by' => $request->user()->id,
                'reversal_reason' => $data['reversal_reason'] ?? null,
            ]);
            FinancialAuditLog::record($businessId, $expense, 'reversed', $request->user()->id, [
                'amount' => (float) $expense->amount,
                'title' => $expense->title,
                'expense_date' => $expense->expense_date ? $expense->expense_date->toDateString() : null,
            ], $data['reversal_reason'] ?? null);
        });
        ActivityLogger::log('expense.reversed', 'Expense "' . $expense->title . '" reversed', $expense);

        return back()->with('success', __('finance.flash.expense_reversed'));
    }

    /** Soft delete — keeps the audit trail and history. */
    public function destroy(Request $request, Expense $expense)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $expense->business_id === (int) $businessId, 404);
        DB::transaction(function () use ($expense, $businessId, $request) {
            FinancialAuditLog::record($businessId, $expense, 'deleted', $request->user()->id, $expense->only(['title', 'amount', 'expense_date', 'payment_method']), $request->input('reversal_reason'));
            $expense->delete();
        });
        ActivityLogger::log('expense.deleted', 'Expense "' . $expense->title . '" deleted (soft delete)', $expense);

        return back()->with('success', __('finance.flash.expense_deleted'));
    }

    private function payload(array $data, Request $request): array
    {
        $payload = [
            'expense_category_id' => $data['expense_category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'expense_time' => $data['expense_time'] ?? null,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'supplier' => $data['supplier'] ?? null,
            'reference' => $data['reference'] ?? null,
        ];
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $name = Str::random(24) . '.' . strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $payload['attachment_path'] = $file->storeAs('private/businesses/' . (int) $request->user()->business_id . '/finance/expenses', $name, 'local');
        }

        return $payload;
    }

    private function validated(Request $request, int $businessId): array
    {
        return $request->validate([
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
    }
}
