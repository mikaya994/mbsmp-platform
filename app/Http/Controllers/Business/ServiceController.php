<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Form;
use App\Models\Service;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = Service::with(['category', 'form'])->where('business_id', $businessId);
        if ($q = trim((string) $request->query('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }
        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }
        $services = $query->orderBy('sort_order')->orderBy('name')->paginate(12)->withQueryString();
        $categories = Category::where('business_id', $businessId)->orderBy('name')->get();

        return view('business.services.index', compact('services', 'categories'));
    }

    public function create(Request $request)
    {
        $businessId = $request->user()->business_id;
        $categories = Category::where('business_id', $businessId)->orderBy('name')->get();
        $forms = Form::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('title')->get(['id', 'title', 'status']);
        $service = new Service(['is_active' => true, 'is_featured' => false]);

        return view('business.services.form', compact('categories', 'forms', 'service'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId);
        $service = Service::create([
            'business_id' => $businessId,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'name_sw' => $data['name_sw'] ?? null,
            'slug' => $this->uniqueSlug($businessId, $data['name']),
            'description' => $data['description'] ?? null,
            'description_sw' => $data['description_sw'] ?? null,
            'price' => $data['price'] ?? null,
            'duration' => $data['duration'] ?? null,
            'icon' => $data['icon'] ?? null,
            'form_id' => $data['form_id'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
        if ($request->hasFile('image')) {
            $service->update(['image' => $this->storeImage($request->file('image'), $businessId)]);
        }
        ActivityLogger::log('service.created', 'Service "' . $service->name . '" created', $service);

        return redirect()->route('admin.services.index')->with('success', 'Service created.');
    }

    public function edit(Service $service)
    {
        abort_unless((int) $service->business_id === (int) auth()->user()->business_id, 404);
        $businessId = auth()->user()->business_id;
        $categories = Category::where('business_id', $businessId)->orderBy('name')->get();
        $forms = Form::withoutGlobalScopes()->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('title')->get(['id', 'title', 'status']);

        return view('business.services.form', compact('categories', 'forms', 'service'));
    }

    public function update(Request $request, Service $service)
    {
        abort_unless((int) $service->business_id === (int) auth()->user()->business_id, 404);
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId);
        $updates = [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'name_sw' => $data['name_sw'] ?? null,
            'description' => $data['description'] ?? null,
            'description_sw' => $data['description_sw'] ?? null,
            'price' => $data['price'] ?? null,
            'duration' => $data['duration'] ?? null,
            'icon' => $data['icon'] ?? null,
            'form_id' => $data['form_id'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? 0,
        ];
        if ($request->boolean('remove_image')) {
            $updates['image'] = null;
        }
        if ($request->hasFile('image')) {
            $updates['image'] = $this->storeImage($request->file('image'), $businessId);
        }
        $service->update($updates);
        ActivityLogger::log('service.updated', 'Service "' . $service->name . '" updated', $service);

        return redirect()->route('admin.services.index')->with('success', 'Service updated.');
    }

    public function destroy(Service $service)
    {
        abort_unless((int) $service->business_id === (int) auth()->user()->business_id, 404);
        $service->delete();
        ActivityLogger::log('service.deleted', 'Service "' . $service->name . '" deleted', $service);

        return back()->with('success', 'Service deleted.');
    }

    private function validated(Request $request, int $businessId): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'name_sw' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'description_sw' => ['nullable', 'string', 'max:3000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'duration' => ['nullable', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:60'],
            'form_id' => ['nullable', 'integer', Rule::exists('forms', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function uniqueSlug(int $businessId, string $name): string
    {
        $base = Str::slug($name) ?: 'service';
        $slug = $base;
        $i = 2;
        while (Service::withTrashed()->where('business_id', $businessId)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function storeImage($file, int $businessId): string
    {
        $dir = 'uploads/services/' . $businessId;
        $name = 'svc_' . time() . '_' . Str::lower(Str::random(6)) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path($dir), $name);

        return $dir . '/' . $name;
    }
}
