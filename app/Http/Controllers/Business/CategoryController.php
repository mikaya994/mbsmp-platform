<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Form;
use App\Models\Service;
use App\Services\ActivityLogger;
use App\Services\CategoryTree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $tree = CategoryTree::forBusiness($businessId);
        $rows = CategoryTree::flatten($tree);
        $parentOptions = CategoryTree::options($businessId);
        $categoryCount = Category::count();

        return view('business.categories.index', compact('rows', 'parentOptions', 'categoryCount'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId, null);

        DB::transaction(function () use ($data, $request, $businessId) {
            $category = Category::create([
                'business_id' => $businessId,
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'name_sw' => $data['name_sw'] ?? null,
                'slug' => $this->uniqueSlug($businessId, $data['name']),
                'description' => $data['description'] ?? null,
                'description_sw' => $data['description_sw'] ?? null,
                'icon' => $data['icon'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'is_visible' => $request->boolean('is_visible', true),
                'sort_order' => $data['sort_order'] ?? $this->nextSortOrder($businessId, $data['parent_id'] ?? null),
            ]);
            if ($request->hasFile('image')) {
                $category->update(['image' => $this->storeImage($request->file('image'), $businessId)]);
            }
            ActivityLogger::log('category.created', 'Category "' . $category->name . '" created' . ($category->parent ? ' under ' . $category->parent->name : ''), $category);
        });

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $category->business_id === (int) $businessId, 404);
        $data = $this->validated($request, $businessId, $category);

        $updates = [
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'name_sw' => $data['name_sw'] ?? null,
            'description_sw' => $data['description_sw'] ?? null,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'is_visible' => $request->boolean('is_visible'),
            'sort_order' => $data['sort_order'] ?? $category->sort_order,
        ];
        if ($request->boolean('remove_image')) {
            $updates['image'] = null;
        }
        if ($request->hasFile('image')) {
            $updates['image'] = $this->storeImage($request->file('image'), $businessId);
        }
        $category->update($updates);
        ActivityLogger::log('category.updated', 'Category "' . $category->name . '" updated', $category);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $businessId = auth()->user()->business_id;
        abort_unless((int) $category->business_id === (int) $businessId, 404);

        $childCount = Category::where('parent_id', $category->id)->count();
        if ($childCount > 0) {
            return back()->withErrors(['category' => 'Cannot delete "' . $category->name . '": it has ' . $childCount . ' subcategor' . ($childCount === 1 ? 'y' : 'ies') . '. Move or delete the subcategories first.']);
        }

        $category->delete(); // Soft delete: historical submissions, jobs and forms stay intact.
        ActivityLogger::log('category.deleted', 'Category "' . $category->name . '" deleted (soft delete)', $category);

        return back()->with('success', 'Category deleted. Historical records were preserved.');
    }

    public function toggle(Request $request, Category $category)
    {
        abort_unless((int) $category->business_id === (int) auth()->user()->business_id, 404);
        $field = $request->input('field', 'is_active');
        if (! in_array($field, ['is_active', 'is_visible'], true)) {
            abort(422);
        }
        $category->update([$field => ! $category->{$field}]);
        ActivityLogger::log('category.toggled', $category->name . ' ' . $field . ' set to ' . ($category->{$field} ? 'true' : 'false'), $category);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, $field => $category->{$field}]);
        }

        return back()->with('success', $field === 'is_active' ? 'Category availability updated.' : 'Category visibility updated.');
    }

    public function reorder(Request $request)
    {
        $businessId = $request->user()->business_id;
        $items = $request->input('items', []);
        if (! is_array($items)) {
            abort(422);
        }

        $validIds = Category::where('business_id', $businessId)->pluck('id')->all();
        DB::transaction(function () use ($items, $validIds, $businessId) {
            foreach ($items as $item) {
                $id = (int) ($item['id'] ?? 0);
                if (! in_array($id, $validIds, true)) {
                    continue;
                }
                Category::where('id', $id)->where('business_id', $businessId)->update(['sort_order' => (int) ($item['sort_order'] ?? 0)]);
            }
        });
        ActivityLogger::log('category.reordered', 'Categories reordered via drag and drop');

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, int $businessId, ?Category $category): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_sw' => ['nullable', 'string', 'max:120'],
            'description_sw' => ['nullable', 'string', 'max:1000'],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ]);

        if ($category && ! empty($data['parent_id'])) {
            $blocked = array_merge([$category->id], $category->descendantIds());
            if (in_array((int) $data['parent_id'], $blocked, true)) {
                throw ValidationException::withMessages(['parent_id' => 'A category cannot be moved under itself or one of its subcategories.']);
            }
        }

        return $data;
    }

    private function uniqueSlug(int $businessId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('business_id', $businessId)->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function nextSortOrder(int $businessId, ?int $parentId): int
    {
        return (int) Category::where('business_id', $businessId)
            ->where('parent_id', $parentId)
            ->max('sort_order') + 1;
    }

    private function storeImage($file, int $businessId): string
    {
        $dir = 'uploads/categories/' . $businessId;
        $name = 'cat_' . time() . '_' . Str::lower(Str::random(6)) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path($dir), $name);

        return $dir . '/' . $name;
    }
}
