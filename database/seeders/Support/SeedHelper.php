<?php

namespace Database\Seeders\Support;

use App\Models\Business;
use App\Models\Category;
use App\Models\Form;
use App\Models\FormSection;
use App\Models\FormSubmission;
use App\Models\Service;
use App\Services\FormEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeedHelper
{
    public static function makeForm(Business $business, array $meta, array $schema, string $status = 'draft'): Form
    {
        $form = Form::create([
            'business_id' => $business->id,
            'category_id' => $meta['category_id'] ?? null,
            'service_id' => $meta['service_id'] ?? null,
            'title' => $meta['title'],
            'slug' => Str::slug($meta['title']) . '-' . Str::lower(Str::random(4)),
            'description' => $meta['description'] ?? null,
            'status' => $status,
            'submit_label' => $meta['submit_label'] ?? 'Submit Request',
            'success_message' => $meta['success_message'] ?? null,
            'appearance' => ['theme_color' => $meta['theme_color'] ?? '#2563eb'],
            'sort_order' => $meta['sort_order'] ?? 0,
        ]);

        FormEngine::syncSchema($form, $schema);

        if ($form->sections()->count() === 0) {
            FormSection::create(['business_id' => $business->id, 'form_id' => $form->id, 'title' => 'General Information', 'sort_order' => 0]);
        }

        return $form->fresh();
    }

    public static function submit(Form $form, Business $business, array $customer, array $fields): FormSubmission
    {
        $request = Request::create('/' . $business->slug . '/request/' . $form->slug, 'POST', [
            'customer' => $customer,
            'fields' => $fields,
        ]);

        return FormEngine::submit($form, $business, $request);
    }

    public static function signatureDataUrl(): string
    {
        $img = imagecreatetruecolor(260, 90);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 15, 23, 42);
        imagefilledrectangle($img, 0, 0, 259, 89, $bg);
        imagesetthickness($img, 2);
        imageline($img, 24, 64, 64, 24, $ink);
        imageline($img, 64, 24, 104, 64, $ink);
        imageline($img, 104, 64, 150, 28, $ink);
        imageline($img, 150, 28, 196, 62, $ink);
        imageline($img, 40, 76, 210, 76, $ink);
        ob_start();
        imagepng($img);
        $binary = ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode($binary);
    }

    public static function attachCompletedFile(FormSubmission $submission, int $uploadedBy, string $filename, string $contents): \App\Models\Attachment
    {
        $path = 'private/businesses/' . $submission->business_id . '/submissions/' . $submission->id . '/completed_work/' . uniqid() . '-' . $filename;
        Storage::disk('local')->put($path, $contents);

        return \App\Models\Attachment::create([
            'business_id' => $submission->business_id,
            'submission_id' => $submission->id,
            'job_id' => $submission->job->id,
            'uploaded_by' => $uploadedBy,
            'type' => 'completed_work',
            'original_name' => $filename,
            'path' => $path,
            'mime' => 'application/pdf',
            'size' => strlen($contents),
            'customer_visible' => true,
        ]);
    }
}
