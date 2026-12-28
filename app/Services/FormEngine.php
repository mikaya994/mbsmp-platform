<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Form;
use App\Models\FormCondition;
use App\Models\FormField;
use App\Models\FormFieldOption;
use App\Models\FormSection;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\JobStatusHistory;
use App\Models\SubmissionAnswer;
use App\Support\FormFieldTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class FormEngine
{
    /**
     * Evaluate conditional logic for every field. Returns [field_key => visible].
     */
    public static function visibility(Form $form, array $values): array
    {
        $conditions = $form->conditions()->get()->keyBy('target_field_id');
        $fields = $form->fields()->get();
        $visibility = [];

        foreach ($fields as $field) {
            $condition = $conditions->get($field->id);
            if (! $condition) {
                $visibility[$field->field_key] = true;
                continue;
            }
            $matched = self::evaluateRules($condition->rules ?? [], $values, $condition->match ?: 'all');
            $visibility[$field->field_key] = $condition->action === 'hide' ? ! $matched : $matched;
        }

        return $visibility;
    }

    public static function evaluateRules(array $rules, array $values, string $match = 'all'): bool
    {
        if (empty($rules)) {
            return true;
        }

        $results = [];
        foreach ($rules as $rule) {
            $key = $rule['field_key'] ?? null;
            if (! $key) {
                continue;
            }
            $actual = $values[$key] ?? null;
            $results[] = self::matches($actual, $rule['operator'] ?? 'equals', $rule['value'] ?? '');
        }

        if (empty($results)) {
            return true;
        }

        return $match === 'any' ? in_array(true, $results, true) : ! in_array(false, $results, true);
    }

    public static function matches($actual, string $operator, $expected): bool
    {
        $actualList = is_array($actual) ? array_map('strval', $actual) : null;

        switch ($operator) {
            case 'equals':
                if ($actualList !== null) {
                    return in_array((string) $expected, $actualList, true);
                }
                return strtolower((string) $actual) === strtolower((string) $expected);
            case 'not_equals':
                return ! self::matches($actual, 'equals', $expected);
            case 'contains':
                if ($actualList !== null) {
                    return in_array((string) $expected, $actualList, true);
                }
                return mb_stripos((string) $actual, (string) $expected) !== false;
            case 'not_contains':
                return ! self::matches($actual, 'contains', $expected);
            case 'gt':
                return is_numeric($actual) && (float) $actual > (float) $expected;
            case 'lt':
                return is_numeric($actual) && (float) $actual < (float) $expected;
            case 'is_empty':
                return $actual === null || $actual === '' || $actual === [];
            case 'is_not_empty':
                return ! self::matches($actual, 'is_empty', $expected);
            default:
                return false;
        }
    }

    /**
     * Build validation rules for the dynamic part of a form.
     * Returns ['rules' => [...], 'attributes' => [...], 'messages' => [...]]
     */
    public static function validation(Form $form, array $values): array
    {
        $rules = [];
        $attributes = [];
        $messages = [];
        $visibility = self::visibility($form, $values);
        $fields = $form->fields()->with('options')->get();

        foreach ($fields as $field) {
            if (! FormFieldTypes::isInput($field->type) || ! ($visibility[$field->field_key] ?? true)) {
                continue;
            }
            $settings = $field->settings ?? [];
            $key = 'fields.' . $field->field_key;
            $attributes[$key] = $field->localized('label');
            $fieldRules = [$field->is_required ? 'required' : 'nullable'];

            switch ($field->type) {
                case 'short_text':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:' . (int) ($settings['max_length'] ?? 255);
                    if (! empty($settings['min_length'])) {
                        $fieldRules[] = 'min:' . (int) $settings['min_length'];
                    }
                    break;
                case 'long_text':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:' . (int) ($settings['max_length'] ?? 5000);
                    break;
                case 'email':
                    $fieldRules[] = 'email:rfc';
                    $fieldRules[] = 'max:190';
                    break;
                case 'phone':
                    $fieldRules[] = 'regex:/^[0-9+()\-\s]{6,25}$/';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    if (isset($settings['min']) && $settings['min'] !== '') {
                        $fieldRules[] = 'min:' . $settings['min'];
                    }
                    if (isset($settings['max']) && $settings['max'] !== '') {
                        $fieldRules[] = 'max:' . $settings['max'];
                    }
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                case 'time':
                    $fieldRules[] = 'date_format:H:i';
                    break;
                case 'datetime':
                    $fieldRules[] = 'date';
                    break;
                case 'url':
                    $fieldRules[] = 'url';
                    $fieldRules[] = 'max:2048';
                    break;
                case 'yes_no':
                    $fieldRules[] = Rule::in(['yes', 'no']);
                    break;
                case 'dropdown':
                case 'radio':
                    $fieldRules[] = Rule::in($field->options->pluck('value')->all());
                    break;
                case 'checkboxes':
                    $fieldRules[] = 'array';
                    if (! empty($settings['min_selected'])) {
                        $fieldRules[] = 'min:' . (int) $settings['min_selected'];
                    }
                    if (! empty($settings['max_selected'])) {
                        $fieldRules[] = 'max:' . (int) $settings['max_selected'];
                    }
                    $rules[$key . '.*'] = [Rule::in($field->options->pluck('value')->all())];
                    break;
                case 'file':
                case 'image':
                    // Files arrive as files[field_key][] (always an array).
                    unset($rules[$key]);
                    $fileKey = 'files.' . $field->field_key;
                    $attributes[$fileKey] = $field->label;
                    $attributes[$fileKey . '.*'] = $field->label;
                    $allowed = $field->type === 'image'
                        ? ['jpg', 'jpeg', 'png']
                        : (array) ($settings['allowed_extensions'] ?? FileService::ALLOWED_EXTENSIONS);
                    $maxFiles = max(1, (int) ($settings['max_files'] ?? 1));
                    $rules[$fileKey] = [$field->is_required ? 'required' : 'nullable', 'array', 'max:' . $maxFiles];
                    $rules[$fileKey . '.*'] = ['file', 'mimes:' . implode(',', $allowed), 'max:' . (int) ($settings['max_file_size'] ?? FileService::MAX_KB)];
                    $fieldRules = ['nullable'];
                    break;
                case 'signature':
                    $fieldRules[] = function ($attribute, $value, $fail) {
                        if (! is_string($value) || ! preg_match('/^data:image\/png;base64,[A-Za-z0-9+\/=\r\n]+$/', $value)) {
                            $fail('Please provide a valid signature.');
                        }
                    };
                    break;
            }

            if ($field->type !== 'file' && $field->type !== 'image') {
                $rules[$key] = $fieldRules;
            }
            if (! empty($settings['custom_error'])) {
                $messages[$key . '.required'] = $settings['custom_error'];
                $messages['files.' . $field->field_key . '.required'] = $settings['custom_error'];
            }
        }

        return compact('rules', 'attributes', 'messages');
    }

    /**
     * Validate customer details + dynamic fields.
     */
    public static function validate(Form $form, Request $request): array
    {
        $input = $request->input('fields', []);
        if (! is_array($input)) {
            $input = [];
        }
        $dynamic = self::validation($form, $input);

        $rules = array_merge([
            'customer.name' => ['required', 'string', 'max:150'],
            'customer.phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,25}$/'],
            'customer.email' => ['nullable', 'email:rfc', 'max:190'],
        ], $dynamic['rules']);

        $attributes = array_merge([
            'customer.name' => 'Your Name',
            'customer.phone' => 'Phone Number',
            'customer.email' => 'Email Address',
        ], $dynamic['attributes']);

        $payload = ['customer' => $request->input('customer', []), 'fields' => $input, 'files' => $request->file('files', [])];
        if (! is_array($payload['files'])) {
            $payload['files'] = [];
        }

        return Validator::make($payload, $rules, $dynamic['messages'], $attributes)->validate();
    }

    /**
     * Persist a validated submission: customer, submission, job, answers, files, history.
     */
    public static function submit(Form $form, Business $business, Request $request): FormSubmission
    {
        $customerInput = $request->input('customer', []);
        $values = $request->input('fields', []);
        if (! is_array($values)) {
            $values = [];
        }
        $uploadedFiles = $request->file('files', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [];
        }

        $fields = $form->fields()->with('options')->get();
        $visibility = self::visibility($form, $values);

        return DB::transaction(function () use ($form, $business, $request, $customerInput, $values, $uploadedFiles, $fields, $visibility) {
            $reference = ReferenceNumberService::next($business);

            $customer = Customer::withoutGlobalScopes()
                ->where('business_id', $business->id)
                ->where('phone', $customerInput['phone'])
                ->first();
            if ($customer) {
                $customer->update([
                    'name' => $customerInput['name'],
                    'email' => $customerInput['email'] ?? $customer->email,
                ]);
            } else {
                $customer = Customer::create([
                    'business_id' => $business->id,
                    'name' => $customerInput['name'],
                    'phone' => $customerInput['phone'],
                    'email' => $customerInput['email'] ?? null,
                ]);
            }

            $submission = FormSubmission::create([
                'business_id' => $business->id,
                'form_id' => $form->id,
                'customer_id' => $customer->id,
                'reference_no' => $reference,
                'status' => 'pending_review',
                'customer_name' => $customerInput['name'],
                'customer_phone' => $customerInput['phone'],
                'customer_email' => $customerInput['email'] ?? null,
                'form_title' => $form->title,
                'submitted_at' => now(),
                'ip_address' => $request->ip(),
                'meta' => ['user_agent' => substr((string) $request->userAgent(), 0, 250)],
            ]);

            $service = $form->service;
            $job = Job::create([
                'business_id' => $business->id,
                'submission_id' => $submission->id,
                'title' => $form->title . ' — ' . $customer->name,
                'description' => $form->description,
                'priority' => 'normal',
                'status' => 'pending_review',
                'payment_status' => 'pending',
                'price' => $service && $service->price !== null ? $service->price : null,
            ]);

            JobStatusHistory::create([
                'business_id' => $business->id,
                'job_id' => $job->id,
                'submission_id' => $submission->id,
                'from_status' => null,
                'to_status' => 'pending_review',
                'note' => 'Request submitted by customer',
                'changed_by' => null,
                'created_at' => now(),
            ]);

            foreach ($fields as $field) {
                if (FormFieldTypes::isStatic($field->type)) {
                    continue;
                }
                if (! ($visibility[$field->field_key] ?? true)) {
                    continue;
                }

                $answer = [
                    'business_id' => $business->id,
                    'submission_id' => $submission->id,
                    'form_field_id' => $field->id,
                    'field_key' => $field->field_key,
                    'field_label' => $field->label,
                    'value' => null,
                    'file_path' => null,
                ];

                if (FormFieldTypes::isFile($field->type)) {
                    $files = $uploadedFiles[$field->field_key] ?? [];
                    if ($files instanceof \Illuminate\Http\UploadedFile) {
                        $files = [$files];
                    }
                    $names = [];
                    foreach ((array) $files as $file) {
                        if (! $file) {
                            continue;
                        }
                        $attachment = FileService::storeUploaded($file, $business->id, $submission->id, 'submission', $job->id);
                        $names[] = $attachment->original_name;
                        if ($answer['file_path'] === null) {
                            $answer['file_path'] = $attachment->path;
                        }
                    }
                    $answer['value'] = implode(', ', $names);
                } elseif ($field->type === 'signature') {
                    $sig = $values[$field->field_key] ?? null;
                    if (is_string($sig) && $sig !== '') {
                        $attachment = FileService::storeSignature($sig, $business->id, $submission->id, $field->id);
                        if ($attachment) {
                            $attachment->update(['job_id' => $job->id]);
                            $answer['file_path'] = $attachment->path;
                            $answer['value'] = 'Signed';
                        }
                    }
                } else {
                    $value = $values[$field->field_key] ?? null;
                    if (is_array($value)) {
                        $value = json_encode(array_values($value));
                    }
                    $answer['value'] = $value === null ? null : (string) $value;
                }

                SubmissionAnswer::create($answer);
            }

            NotificationService::notifyPermission(
                $business->id,
                'requests.view',
                'new_request',
                'New customer request ' . $reference,
                $customer->name . ' submitted “' . $form->title . '”.',
                ['submission_id' => $submission->id, 'reference_no' => $reference],
                route('admin.submissions.show', $submission->id)
            );

            ActivityLogger::log('request.submitted', 'Customer request ' . $reference . ' submitted for ' . $form->title, $submission, ['reference_no' => $reference], $business->id);

            return $submission;
        });
    }

    /**
     * Export the form definition (used by templates and duplication).
     */
    public static function exportSchema(Form $form): array
    {
        $form->load(['sections.fields.options', 'fields.options', 'conditions']);
        $fieldsBySection = $form->fields->groupBy('section_id');
        $conditions = $form->conditions->keyBy('target_field_id');

        $mapField = function (FormField $field) use ($conditions) {
            $logic = null;
            if ($cond = $conditions->get($field->id)) {
                $logic = ['action' => $cond->action, 'match' => $cond->match, 'rules' => $cond->rules];
            }

            return [
                'type' => $field->type,
                'label' => $field->label,
                'label_sw' => $field->label_sw,
                'field_key' => $field->field_key,
                'placeholder' => $field->placeholder,
                'placeholder_sw' => $field->placeholder_sw,
                'help_text' => $field->help_text,
                'help_text_sw' => $field->help_text_sw,
                'is_required' => (bool) $field->is_required,
                'default_value' => $field->default_value,
                'default_value_sw' => $field->default_value_sw,
                'settings' => $field->settings ?: [],
                'options' => $field->options->map(fn ($o) => ['label' => $o->label, 'label_sw' => $o->label_sw, 'value' => $o->value])->values()->all(),
                'logic' => $logic,
            ];
        };

        $sections = [];
        foreach ($form->sections as $section) {
            $sections[] = [
                'title' => $section->title,
                'title_sw' => $section->title_sw,
                'description' => $section->description,
                'description_sw' => $section->description_sw,
                'fields' => collect($fieldsBySection->get($section->id, []))->map($mapField)->values()->all(),
            ];
        }
        $orphans = collect($fieldsBySection->get(null, []))->map($mapField)->values()->all();
        if (! empty($orphans)) {
            if (empty($sections)) {
                $sections[] = ['title' => 'General Information', 'description' => null, 'fields' => $orphans];
            } else {
                $sections[0]['fields'] = array_merge($sections[0]['fields'], $orphans);
            }
        }

        return [
            'title' => $form->title,
            'title_sw' => $form->title_sw,
            'description' => $form->description,
            'description_sw' => $form->description_sw,
            'submit_label' => $form->submit_label,
            'submit_label_sw' => $form->submit_label_sw,
            'success_message' => $form->success_message,
            'success_message_sw' => $form->success_message_sw,
            'appearance' => $form->appearance ?: [],
            'sections' => $sections,
        ];
    }

    /**
     * Replace the form structure from a schema array (builder save / template apply).
     * Keys: sections[] => [title, description, fields[] => [type,label,field_key,...,options[],logic?]]
     */
    public static function syncSchema(Form $form, array $schema): void
    {
        $form->load(['sections', 'fields.options', 'conditions']);

        // Existing ids are re-used when the client sends matching field_key to preserve answer references.
        $existingFields = $form->fields->keyBy('field_key');
        $existingSections = $form->sections;

        $keepSectionIds = [];
        $keepFieldIds = [];
        $keepOptionFieldIds = [];
        $conditionRows = [];
        $usedKeys = [];

        $sections = $schema['sections'] ?? [];
        foreach (array_values($sections) as $sIndex => $sectionData) {
            $title = trim((string) ($sectionData['title'] ?? '')) ?: 'Section ' . ($sIndex + 1);
            $section = $existingSections->first(function ($s) use ($sectionData, $title) {
                return (isset($sectionData['id']) && $s->id == $sectionData['id']) || $s->title === $title;
            });
            $swTitle = isset($sectionData['title_sw']) && trim((string) $sectionData['title_sw']) !== '' ? (string) $sectionData['title_sw'] : null;
            if ($section) {
                $section->update(['title' => $title, 'title_sw' => $swTitle, 'description' => $sectionData['description'] ?? null, 'description_sw' => $sectionData['description_sw'] ?? null, 'sort_order' => $sIndex]);
            } else {
                $section = FormSection::create([
                    'business_id' => $form->business_id,
                    'form_id' => $form->id,
                    'title' => $title,
                    'title_sw' => $swTitle,
                    'description' => $sectionData['description'] ?? null,
                    'description_sw' => $sectionData['description_sw'] ?? null,
                    'sort_order' => $sIndex,
                ]);
            }
            $keepSectionIds[] = $section->id;

            foreach (array_values($sectionData['fields'] ?? []) as $fIndex => $fieldData) {
                $field = self::syncField($form, $section->id, $fieldData, $fIndex, $existingFields, $usedKeys, $keepFieldIds, $keepOptionFieldIds, $conditionRows);
            }
        }

        // Fields that were not included anywhere are deleted.
        $deleteFields = $form->fields->whereNotIn('id', $keepFieldIds);
        foreach ($deleteFields as $field) {
            $field->delete();
        }
        $deleteSections = $form->sections->whereNotIn('id', $keepSectionIds);
        foreach ($deleteSections as $section) {
            $section->delete();
        }

        // Rebuild conditions
        $form->conditions()->delete();
        foreach ($conditionRows as $row) {
            if (in_array($row['target_field_id'], $keepFieldIds, true)) {
                FormCondition::create($row + ['business_id' => $form->business_id, 'form_id' => $form->id]);
            }
        }
    }

    private static function syncField(Form $form, int $sectionId, array $data, int $sortOrder, $existingFields, array &$usedKeys, array &$keepFieldIds, array &$keepOptionFieldIds, array &$conditionRows): FormField
    {
        $type = $data['type'] ?? 'short_text';
        if (! FormFieldTypes::isValid($type)) {
            $type = 'short_text';
        }
        $label = trim((string) ($data['label'] ?? '')) ?: FormFieldTypes::label($type);
        $key = trim((string) ($data['field_key'] ?? ''));
        if ($key === '') {
            $key = self::uniqueKey($form, $label, $usedKeys);
        }
        if (isset($usedKeys[$key])) {
            $key = self::uniqueKey($form, $label, $usedKeys);
        }
        $usedKeys[$key] = true;

        $field = $existingFields->get($key);
        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];
        $settings = array_filter($settings, fn ($v) => $v !== null && $v !== '');

        if ($field) {
            $localized = [
                'label_sw' => isset($data['label_sw']) && trim((string) $data['label_sw']) !== '' ? (string) $data['label_sw'] : null,
                'placeholder_sw' => isset($data['placeholder_sw']) && trim((string) $data['placeholder_sw']) !== '' ? (string) $data['placeholder_sw'] : null,
                'help_text_sw' => isset($data['help_text_sw']) && trim((string) $data['help_text_sw']) !== '' ? (string) $data['help_text_sw'] : null,
                'default_value_sw' => isset($data['default_value_sw']) && trim((string) $data['default_value_sw']) !== '' ? (string) $data['default_value_sw'] : null,
            ];
            $field->update([
                'section_id' => $sectionId,
                'type' => $type,
                'label' => $label,
                'placeholder' => $data['placeholder'] ?? null,
                'help_text' => $data['help_text'] ?? null,
                'is_required' => (bool) ($data['is_required'] ?? false),
                'default_value' => isset($data['default_value']) ? (string) $data['default_value'] : null,
                'settings' => $settings ?: null,
                'sort_order' => $sortOrder,
            ] + $localized);
        } else {
            $field = FormField::create([
                'business_id' => $form->business_id,
                'form_id' => $form->id,
                'section_id' => $sectionId,
                'type' => $type,
                'label' => $label,
                'field_key' => $key,
                'placeholder' => $data['placeholder'] ?? null,
                'help_text' => $data['help_text'] ?? null,
                'is_required' => (bool) ($data['is_required'] ?? false),
                'default_value' => isset($data['default_value']) ? (string) $data['default_value'] : null,
                'settings' => $settings ?: null,
                'sort_order' => $sortOrder,
                'label_sw' => isset($data['label_sw']) && trim((string) $data['label_sw']) !== '' ? (string) $data['label_sw'] : null,
                'placeholder_sw' => isset($data['placeholder_sw']) && trim((string) $data['placeholder_sw']) !== '' ? (string) $data['placeholder_sw'] : null,
                'help_text_sw' => isset($data['help_text_sw']) && trim((string) $data['help_text_sw']) !== '' ? (string) $data['help_text_sw'] : null,
                'default_value_sw' => isset($data['default_value_sw']) && trim((string) $data['default_value_sw']) !== '' ? (string) $data['default_value_sw'] : null,
            ]);
        }
        $keepFieldIds[] = $field->id;

        // Options
        if (FormFieldTypes::hasOptions($type)) {
            $field->options()->delete();
            foreach (array_values($data['options'] ?? []) as $oIndex => $option) {
                $optLabel = trim((string) ($option['label'] ?? ''));
                if ($optLabel === '') {
                    continue;
                }
                $optValue = trim((string) ($option['value'] ?? ''));
                if ($optValue === '') {
                    $optValue = $optLabel;
                }
                FormFieldOption::create([
                    'business_id' => $form->business_id,
                    'field_id' => $field->id,
                    'label' => $optLabel,
                    'label_sw' => isset($option['label_sw']) && trim((string) $option['label_sw']) !== '' ? (string) $option['label_sw'] : null,
                    'value' => $optValue,
                    'sort_order' => $oIndex,
                ]);
            }
        } else {
            $field->options()->delete();
        }

        if (! empty($data['logic']) && ! empty($data['logic']['rules'])) {
            $conditionRows[] = [
                'target_field_id' => $field->id,
                'action' => ($data['logic']['action'] ?? 'show') === 'hide' ? 'hide' : 'show',
                'match' => ($data['logic']['match'] ?? 'all') === 'any' ? 'any' : 'all',
                'rules' => array_values($data['logic']['rules']),
            ];
        }

        return $field;
    }

    private static function uniqueKey(Form $form, string $label, array $usedKeys): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $label), '_'));
        if ($base === '') {
            $base = 'field';
        }
        $base = substr($base, 0, 45);
        $key = $base;
        $i = 2;
        $existing = FormField::withoutGlobalScopes()->where('form_id', $form->id)->pluck('field_key')->all();
        while (isset($usedKeys[$key]) || in_array($key, $existing, true)) {
            $key = $base . '_' . $i++;
        }

        return $key;
    }
}
