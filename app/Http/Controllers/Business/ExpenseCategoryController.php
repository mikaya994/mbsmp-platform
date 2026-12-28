<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->where('business_id', $businessId)->whereNull('deleted_at')],
            'name_sw' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'description_sw' => ['nullable', 'string', 'max:255'],
        ]);
        $category = ExpenseCategory::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'name_sw' => $data['name_sw'] ?? null,
            'description' => $data['description'] ?? null,
            'description_sw' => $data['description_sw'] ?? null,
        ]);
        ActivityLogger::log('expense_category.created', 'Expense category "' . $category->name . '" created', $category);

        return back()->with('success', __('finance.flash.category_created'));
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $expenseCategory->business_id === (int) $businessId, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->where('business_id', $businessId)->whereNull('deleted_at')->ignore($expenseCategory->id)],
            'name_sw' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'description_sw' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $expenseCategory->update([
            'name' => $data['name'],
            'name_sw' => $data['name_sw'] ?? null,
            'description' => $data['description'] ?? null,
            'description_sw' => $data['description_sw'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);
        ActivityLogger::log('expense_category.updated', 'Expense category "' . $expenseCategory->name . '" updated', $expenseCategory);

        return back()->with('success', __('finance.flash.category_updated'));
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory)
    {
        abort_unless((int) $expenseCategory->business_id === (int) $request->user()->business_id, 404);
        $expenseCategory->delete();
        ActivityLogger::log('expense_category.deleted', 'Expense category "' . $expenseCategory->name . '" deleted', $expenseCategory);

        return back()->with('success', __('finance.flash.category_deleted'));
    }

    /** Install the suggested starter categories (skips names that already exist). */
    public function seedDefaults(Request $request)
    {
        $businessId = $request->user()->business_id;
        $existing = ExpenseCategory::withTrashed()->where('business_id', $businessId)->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $created = 0;
        foreach (ExpenseCategory::DEFAULTS as $row) {
            if (in_array(mb_strtolower($row['name']), $existing, true)) {
                continue;
            }
            ExpenseCategory::create([
                'business_id' => $businessId,
                'name' => $row['name'],
                'name_sw' => $row['name_sw'] ?? null,
                'is_active' => true,
            ]);
            $created++;
        }
        ActivityLogger::log('expense_category.defaults_seeded', $created . ' suggested expense categories added');

        return back()->with('success', __('finance.flash.defaults_seeded', ['count' => $created]));
    }
}
