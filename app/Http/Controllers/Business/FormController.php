<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Form;
use App\Models\FormSection;
use App\Models\Service;
use App\Services\ActivityLogger;
use App\Services\FormEngine;
use App\Services\SitePresenter;
use App\Support\FormFieldTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = Form::with(['category', 'service'])->withCount(['fields', 'submissions']);
        if ($q = trim((string) $request->query('q'))) {
            $query->where('title', 'like', "%{$q}%");
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        $forms = $query->orderBy('sort_order')->latest('id')->paginate(10)->withQueryString();
        $categories = Category::where('business_id', $businessId)->orderBy('name')->get();
        $services = Service::where('business_id', $businessId)->orderBy('name')->get();

        return view('business.forms.index', compact('forms', 'categories', 'services'));
    }

    public function create()
    {
        $businessId = auth()->user()->business_id;
        $categories = Category::where('business_id', $businessId)->orderBy('name')->get();
        $services = Service::where('business_id', $businessId)->orderBy('name')->get();
        $forms = Form::orderBy('title')->get(['id', 'title']);

        return view('business.forms.create', compact('categories', 'services', 'forms'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'title_sw' => ['nullable', 'string', 'max:190'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_sw' => ['nullable', 'string', 'max:2000'],
        ]);

        $form = DB::transaction(function () use ($data, $businessId) {
            $form = Form::create([
                'business_id' => $businessId,
                'category_id' => $data['category_id'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'title' => $data['title'],
                'title_sw' => $data['title_sw'] ?? null,
                'slug' => $this->uniqueSlug($businessId, $data['title']),
                'description' => $data['description'] ?? null,
                'description_sw' => $data['description_sw'] ?? null,
                'status' => 'draft',
                'submit_label' => 'Submit Request',
                'appearance' => ['theme_color' => '#2563eb'],
            ]);
            FormSection::create([
                'business_id' => $businessId,
                'form_id' => $form->id,
                'title' => 'General Information',
                'description' => null,
                'sort_order' => 0,
            ]);

            return $form;
        });

        ActivityLogger::log('form.created', 'Form "' . $form->title . '" created', $form);

        return redirect()->route('admin.forms.builder', $form)->with('success', 'Form created. Drag fields from the left panel to start building.');
    }

    public function builder(Form $form)
    {
        $businessId = auth()->user()->business_id;
        abort_unless((int) $form->business_id === (int) $businessId, 404);
        $form->load(['sections.fields.options', 'fields.options', 'conditions', 'category', 'service']);
        $schema = FormEngine::exportSchema($form);

        return view('business.forms.builder', [
            'form' => $form,
            'schema' => $schema,
            'types' => FormFieldTypes::all(),
            'categories' => Category::where('business_id', $businessId)->orderBy('name')->get(),
            'services' => Service::where('business_id', $businessId)->orderBy('name')->get(),
        ]);
    }

    public function builderData(Form $form)
    {
        abort_unless((int) $form->business_id === (int) auth()->user()->business_id, 404);
        $form->load(['sections.fields.options', 'fields.options', 'conditions']);

        return response()->json([
            'schema' => FormEngine::exportSchema($form),
            'types' => FormFieldTypes::all(),
        ]);
    }

    public function saveSchema(Request $request, Form $form)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $form->business_id === (int) $businessId, 404);

        $payload = $request->json()->all();
        $title = trim((string) ($payload['title'] ?? $form->title));
        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'Form title is required.'], 422);
        }
        $sections = $payload['sections'] ?? [];
        if (! is_array($sections)) {
            return response()->json(['ok' => false, 'message' => 'Invalid form structure.'], 422);
        }

        try {
            DB::transaction(function () use ($form, $payload, $title, $sections) {
                $appearance = $payload['appearance'] ?? ($form->appearance ?: []);
                if (! is_array($appearance)) {
                    $appearance = [];
                }
                $form->update([
                    'title' => $title,
                    'title_sw' => array_key_exists('title_sw', $payload) ? ((string) $payload['title_sw'] ?: null) : $form->title_sw,
                    'description' => isset($payload['description']) ? (string) $payload['description'] : $form->description,
                    'description_sw' => array_key_exists('description_sw', $payload) ? ((string) $payload['description_sw'] ?: null) : $form->description_sw,
                    'submit_label' => trim((string) ($payload['submit_label'] ?? $form->submit_label)) ?: 'Submit Request',
                    'submit_label_sw' => array_key_exists('submit_label_sw', $payload) ? ((string) $payload['submit_label_sw'] ?: null) : $form->submit_label_sw,
                    'success_message' => isset($payload['success_message']) ? (string) $payload['success_message'] : $form->success_message,
                    'success_message_sw' => array_key_exists('success_message_sw', $payload) ? ((string) $payload['success_message_sw'] ?: null) : $form->success_message_sw,
                    'appearance' => $appearance,
                ]);
                FormEngine::syncSchema($form, ['sections' => $sections]);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => 'Could not save the form: ' . $e->getMessage()], 422);
        }

        ActivityLogger::log('form.builder_saved', 'Form "' . $form->title . '" structure saved', $form);
        $form->refresh()->load(['sections.fields.options', 'fields.options', 'conditions']);

        return response()->json([
            'ok' => true,
            'message' => 'Form saved.',
            'schema' => FormEngine::exportSchema($form),
        ]);
    }

    public function update(Request $request, Form $form)
    {
        abort_unless((int) $form->business_id === (int) auth()->user()->business_id, 404);
        $businessId = $request->user()->business_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'alpha_dash', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'available_from' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:available_from'],
            'success_message' => ['nullable', 'string', 'max:1000'],
            'submit_label' => ['required', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'theme_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $slug = $data['slug'] ? Str::slug($data['slug']) : $form->slug;
        if ($slug !== $form->slug) {
            $exists = Form::withTrashed()->where('business_id', $businessId)->where('slug', $slug)->where('id', '!=', $form->id)->exists();
            if ($exists) {
                throw ValidationException::withMessages(['slug' => 'That public slug is already used by another form.']);
            }
        }

        $appearance = $form->appearance ?: [];
        $appearance['theme_color'] = $data['theme_color'] ?? ($appearance['theme_color'] ?? '#2563eb');

        $form->update([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'service_id' => $data['service_id'] ?? null,
            'available_from' => $data['available_from'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'success_message' => $data['success_message'] ?? null,
            'submit_label' => $data['submit_label'],
            'sort_order' => $data['sort_order'] ?? 0,
            'appearance' => $appearance,
        ]);

        ActivityLogger::log('form.updated', 'Form "' . $form->title . '" settings updated', $form);

        return back()->with('success', 'Form settings saved.');
    }

    public function publish(Request $request, Form $form)
    {
        abort_unless((int) $form->business_id === (int) auth()->user()->business_id, 404);
        $hasInput = $form->fields()->whereNotIn('type', FormFieldTypes::STATIC_TYPES)->exists();
        if (! $hasInput) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Add at least one input field before publishing.'], 422);
            }
            return back()->withErrors(['form' => 'Add at least one input field before publishing.']);
        }
        $form->update(['status' => 'published']);
        ActivityLogger::log('form.published', 'Form "' . $form->title . '" published', $form);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'published', 'message' => 'Form published. Public link is live.']);
        }

        return back()->with('success', 'Form published.');
    }

    public function unpublish(Request $request, Form $form)
    {
        abort_unless((int) $form->business_id === (int) auth()->user()->business_id, 404);
        $form->update(['status' => 'draft']);
        ActivityLogger::log('form.unpublished', 'Form "' . $form->title . '" unpublished', $form);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'draft', 'message' => 'Form moved back to draft.']);
        }

        return back()->with('success', 'Form unpublished.');
    }

    public function duplicate(Form $form)
    {
        $businessId = auth()->user()->business_id;
        abort_unless((int) $form->business_id === (int) $businessId, 404);
        $schema = FormEngine::exportSchema($form);

        $copy = DB::transaction(function () use ($form, $schema, $businessId) {
            $copy = Form::create([
                'business_id' => $businessId,
                'category_id' => $form->category_id,
                'service_id' => $form->service_id,
                'title' => $form->title . ' (Copy)',
                'slug' => $this->uniqueSlug($businessId, $form->title . ' copy'),
                'description' => $form->description,
                'status' => 'draft',
                'appearance' => $form->appearance,
                'available_from' => $form->available_from,
                'expires_at' => $form->expires_at,
                'success_message' => $form->success_message,
                'submit_label' => $form->submit_label,
                'sort_order' => $form->sort_order,
            ]);
            FormEngine::syncSchema($copy, $schema);

            return $copy;
        });

        ActivityLogger::log('form.duplicated', 'Form "' . $form->title . '" duplicated as "' . $copy->title . '"', $copy);

        return redirect()->route('admin.forms.builder', $copy)->with('success', 'Form duplicated. You are editing the copy.');
    }

    public function preview(Form $form)
    {
        $business = auth()->user()->business->load(['branding', 'settings']);
        abort_unless((int) $form->business_id === (int) $business->id, 404);
        $form->load(['sections.fields.options', 'fields.options', 'conditions', 'category', 'service']);
        $schema = FormEngine::exportSchema($form);
        $branding = SitePresenter::brandingValues($business, false);

        return view('business.forms.preview', compact('form', 'schema', 'business', 'branding'));
    }

    public function destroy(Form $form)
    {
        abort_unless((int) $form->business_id === (int) auth()->user()->business_id, 404);
        $form->delete();
        ActivityLogger::log('form.deleted', 'Form "' . $form->title . '" deleted (soft delete; submissions preserved)', $form);

        return redirect()->route('admin.forms.index')->with('success', 'Form deleted. Existing submissions were preserved.');
    }

    private function uniqueSlug(int $businessId, string $title): string
    {
        $base = Str::slug($title) ?: 'form';
        $slug = $base;
        $i = 2;
        while (Form::withTrashed()->where('business_id', $businessId)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
