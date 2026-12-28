<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\FormSection;
use App\Services\ActivityLogger;
use App\Services\FormEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormTemplateController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $templates = FormTemplate::withoutGlobalScopes()
            ->where(function ($q) use ($businessId) {
                $q->where('business_id', $businessId)->orWhere('is_global', true);
            })
            ->orderByDesc('is_global')
            ->orderBy('name')
            ->get();

        return view('business.forms.templates', compact('templates'));
    }

    public function store(Request $request, Form $form)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $form->business_id === (int) $businessId, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $template = FormTemplate::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'schema' => FormEngine::exportSchema($form),
            'is_global' => false,
        ]);
        ActivityLogger::log('form_template.saved', 'Form "' . $form->title . '" saved as template "' . $template->name . '"', $template);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Saved as template.']);
        }

        return back()->with('success', 'Form saved as a reusable template.');
    }

    public function createFromTemplate(Request $request, FormTemplate $template)
    {
        $businessId = $request->user()->business_id;
        abort_unless($template->is_global || (int) $template->business_id === (int) $businessId, 404);

        $data = $request->validate(['title' => ['nullable', 'string', 'max:190']]);
        $title = trim((string) ($data['title'] ?? '')) ?: $template->name;

        $form = DB::transaction(function () use ($template, $title, $businessId) {
            $form = Form::create([
                'business_id' => $businessId,
                'title' => $title,
                'slug' => $this->uniqueSlug($businessId, $title),
                'description' => $template->schema['description'] ?? null,
                'status' => 'draft',
                'submit_label' => $template->schema['submit_label'] ?? 'Submit Request',
                'success_message' => $template->schema['success_message'] ?? null,
                'appearance' => $template->schema['appearance'] ?? ['theme_color' => '#2563eb'],
            ]);
            FormEngine::syncSchema($form, $template->schema);
            if ($form->sections()->count() === 0) {
                FormSection::create(['business_id' => $businessId, 'form_id' => $form->id, 'title' => 'General Information', 'sort_order' => 0]);
            }

            return $form;
        });

        ActivityLogger::log('form.created_from_template', 'Form "' . $form->title . '" created from template "' . $template->name . '"', $form);

        return redirect()->route('admin.forms.builder', $form)->with('success', 'Form created from template "' . $template->name . '".');
    }

    public function destroy(FormTemplate $template)
    {
        $businessId = auth()->user()->business_id;
        abort_unless((int) $template->business_id === (int) $businessId && ! $template->is_global, 404);
        $template->delete();
        ActivityLogger::log('form_template.deleted', 'Template "' . $template->name . '" deleted');

        return back()->with('success', 'Template deleted.');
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
