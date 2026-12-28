<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\FormSubmission;
use App\Models\JobInternalNote;
use App\Models\JobStatusHistory;
use App\Models\Notification;
use Database\Seeders\Support\SeedHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class FormSubmissionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function publicPost($business, $form, array $customer, array $fields, array $files = [])
    {
        return $this->post('/' . $business->slug . '/request/' . $form->slug, array_merge([
            'customer' => $customer,
            'fields' => $fields,
        ], $files ? ['files' => $files] : []));
    }

    public function test_public_submission_creates_request_answers_job_history_and_notification()
    {
        [$business, $admin] = $this->makeBusiness('Submit Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);

        $this->get('/' . $business->slug . '/request/' . $form->slug)->assertOk()->assertSee($form->title);

        $response = $this->publicPost($business, $form,
            ['name' => 'Asha Juma', 'phone' => '+255711000222', 'email' => 'asha@example.com'],
            ['request_type' => 'New', 'certificate_number' => 'SHOULD-NOT-BE-SAVED', 'notes' => 'First request']
        );
        $submission = FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->firstOrFail();
        $response->assertRedirect(route('site.form.success', [$business->slug, $form->slug, $submission->reference_no]));

        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', 'Submit Co'), 0, 3));
        $this->assertMatchesRegularExpression('/^' . $prefix . '-' . date('Y') . '-00001$/', $submission->reference_no);
        $this->assertSame('pending_review', $submission->status);
        $this->assertSame('Asha Juma', $submission->customer_name);
        $this->assertNotNull($submission->job);
        $this->assertSame($submission->id, $submission->job->submission_id);
        $this->assertSame('pending_review', $submission->job->status);
        $this->assertSame(2, $submission->answers()->count()); // hidden conditional field is not stored
        $this->assertDatabaseHas('submission_answers', ['submission_id' => $submission->id, 'field_key' => 'request_type', 'value' => 'New']);
        $this->assertDatabaseMissing('submission_answers', ['submission_id' => $submission->id, 'field_key' => 'certificate_number']);
        $this->assertTrue(JobStatusHistory::where('job_id', $submission->job->id)->where('to_status', 'pending_review')->exists());
        $this->assertTrue(Notification::where('business_id', $business->id)->where('user_id', $admin->id)->where('type', 'new_request')->exists());
        $this->assertDatabaseHas('activity_logs', ['action' => 'request.submitted', 'business_id' => $business->id]);

        // Success page shows the reference number.
        $this->get(route('site.form.success', [$business->slug, $form->slug, $submission->reference_no]))
            ->assertOk()->assertSee($submission->reference_no);

        // Second submission increments the reference sequence.
        $this->publicPost($business, $form, ['name' => 'Second Person', 'phone' => '+255711000333'], ['request_type' => 'New']);
        $this->assertDatabaseHas('form_submissions', ['business_id' => $business->id, 'reference_no' => $prefix . '-' . date('Y') . '-00002']);
    }

    public function test_conditional_required_field_is_validated_only_when_visible()
    {
        [$business] = $this->makeBusiness('Logic Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);

        // Verification selected => certificate_number is visible therefore required.
        $this->from('/' . $business->slug . '/request/' . $form->slug)
            ->post('/' . $business->slug . '/request/' . $form->slug, [
                'customer' => ['name' => 'Verify Person', 'phone' => '+255722000111'],
                'fields' => ['request_type' => 'Verification'],
            ])->assertSessionHasErrors('fields.certificate_number');
        $this->assertSame(0, FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->count());

        // Providing the certificate number passes.
        $this->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'Verify Person', 'phone' => '+255722000111'],
            'fields' => ['request_type' => 'Verification', 'certificate_number' => 'CERT-9001'],
        ])->assertRedirect();
        $submission = FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('submission_answers', ['submission_id' => $submission->id, 'field_key' => 'certificate_number', 'value' => 'CERT-9001']);

        // 'New' hides the certificate field => not required and not stored.
        $this->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'New Person', 'phone' => '+255722000222'],
            'fields' => ['request_type' => 'New'],
        ])->assertRedirect();
        $second = FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->where('customer_phone', '+255722000222')->firstOrFail();
        $this->assertDatabaseMissing('submission_answers', ['submission_id' => $second->id, 'field_key' => 'certificate_number']);
    }

    public function test_customer_details_and_dynamic_fields_are_validated()
    {
        [$business] = $this->makeBusiness('Valid Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);

        $this->from('/' . $business->slug . '/request/' . $form->slug)
            ->post('/' . $business->slug . '/request/' . $form->slug, [
                'customer' => ['name' => '', 'phone' => 'abc', 'email' => 'not-an-email'],
                'fields' => ['request_type' => 'Invalid-Value'],
            ])->assertSessionHasErrors(['customer.name', 'customer.phone', 'customer.email', 'fields.request_type']);
    }

    public function test_file_uploads_and_signature_are_stored_as_attachments()
    {
        Storage::fake('local');
        [$business] = $this->makeBusiness('Files Co');
        $schema = ['sections' => [[
            'title' => 'Docs',
            'fields' => [
                ['type' => 'file', 'label' => 'Supporting document', 'field_key' => 'document', 'is_required' => true, 'settings' => ['allowed_extensions' => ['pdf', 'png'], 'max_files' => 2, 'max_file_size' => 2048]],
                ['type' => 'signature', 'label' => 'Signature', 'field_key' => 'signature', 'is_required' => true],
            ],
        ]]];
        $form = $this->makeForm($business, $schema, true);

        $file = UploadedFile::fake()->create('certificate.pdf', 120, 'application/pdf');
        $this->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'File Person', 'phone' => '+255733000444'],
            'fields' => ['signature' => SeedHelper::signatureDataUrl()],
            'files' => ['document' => [$file]],
        ])->assertRedirect();

        $submission = FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('attachments', ['submission_id' => $submission->id, 'type' => 'submission', 'original_name' => 'certificate.pdf']);
        $this->assertDatabaseHas('attachments', ['submission_id' => $submission->id, 'type' => 'signature']);
        $attachments = Attachment::withoutGlobalScopes()->where('submission_id', $submission->id)->get();
        $this->assertCount(2, $attachments);
        foreach ($attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
        }

        // Wrong file type is rejected.
        $exe = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');
        $this->from('/' . $business->slug . '/request/' . $form->slug)->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'Bad File', 'phone' => '+255733000555'],
            'fields' => ['signature' => SeedHelper::signatureDataUrl()],
            'files' => ['document' => [$exe]],
        ])->assertSessionHasErrors('files.document.0');

        // Missing required file is rejected.
        $this->from('/' . $business->slug . '/request/' . $form->slug)->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'No File', 'phone' => '+255733000666'],
            'fields' => ['signature' => SeedHelper::signatureDataUrl()],
        ])->assertSessionHasErrors('files.document');
    }

    public function test_customer_tracking_verifies_phone_and_gates_downloads()
    {
        Storage::fake('local');
        [$business] = $this->makeBusiness('Track Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);

        $this->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'Track Person', 'phone' => '+255744111222'],
            'fields' => ['request_type' => 'New'],
        ])->assertRedirect();
        $submission = FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->firstOrFail();
        $reference = $submission->reference_no;

        // Wrong phone is rejected.
        $this->from('/' . $business->slug . '/track')->post('/' . $business->slug . '/track', ['reference' => $reference, 'phone' => '+255700000000'])
            ->assertSessionHasErrors('reference');
        $this->get('/' . $business->slug . '/track/' . $reference)->assertRedirect(route('site.track', $business->slug));

        // Correct phone verifies and redirects to result.
        JobInternalNote::create(['business_id' => $business->id, 'job_id' => $submission->job->id, 'note' => 'SECRET-INTERNAL-NOTE', 'created_at' => now()]);
        $this->post('/' . $business->slug . '/track', ['reference' => strtolower($reference), 'phone' => '0744 111 222'])->assertRedirect(route('site.track.result', [$business->slug, $reference]));
        $this->get('/' . $business->slug . '/track/' . $reference)->assertOk()
            ->assertSee($reference)->assertDontSee('SECRET-INTERNAL-NOTE');

        // Completed file exists but delivery is not yet authorized -> download forbidden.
        $path = 'private/businesses/' . $business->id . '/submissions/' . $submission->id . '/completed_work/done.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 done');
        $attachment = Attachment::create([
            'business_id' => $business->id, 'submission_id' => $submission->id, 'job_id' => $submission->job->id,
            'type' => 'completed_work', 'original_name' => 'Done.pdf', 'path' => $path, 'mime' => 'application/pdf', 'size' => 12, 'customer_visible' => true,
        ]);
        $this->get(route('site.track.download', [$business->slug, $reference, $attachment->id]))->assertForbidden();

        // Authorize delivery -> download works.
        $submission->job->update(['delivery_authorized' => true, 'delivery_authorized_at' => now()]);
        $this->get(route('site.track.download', [$business->slug, $reference, $attachment->id]))->assertOk()->assertDownload('Done.pdf');

        // A private (not customer visible) attachment is still forbidden.
        $attachment->update(['customer_visible' => false]);
        $this->get(route('site.track.download', [$business->slug, $reference, $attachment->id]))->assertForbidden();
    }

    public function test_form_builder_schema_save_publish_duplicate_and_templates()
    {
        [$business, $admin] = $this->makeBusiness('Builder Co');
        $category = $this->makeCategory($business, 'Category One');
        $form = $this->makeForm($business, ['sections' => [['title' => 'Empty', 'fields' => []]]], false, ['category_id' => $category->id]);

        // Cannot publish a form without input fields.
        $this->actingAs($admin)->postJson('/admin/forms/' . $form->id . '/publish')->assertStatus(422);

        $schema = [
            'title' => 'Updated Form Title',
            'description' => 'Updated description',
            'submit_label' => 'Send it',
            'success_message' => 'Thanks!',
            'appearance' => ['theme_color' => '#0d9488'],
            'sections' => [
                ['title' => 'Section A', 'fields' => [
                    ['type' => 'dropdown', 'label' => 'Choice', 'field_key' => 'choice', 'is_required' => true, 'options' => [['label' => 'Yes please', 'value' => 'yes'], ['label' => 'No thanks', 'value' => 'no']]],
                    ['type' => 'short_text', 'label' => 'Reason', 'field_key' => 'reason', 'is_required' => true, 'logic' => ['action' => 'show', 'match' => 'all', 'rules' => [['field_key' => 'choice', 'operator' => 'equals', 'value' => 'yes']]]],
                ]],
                ['title' => 'Section B', 'fields' => [
                    ['type' => 'checkboxes', 'label' => 'Extras', 'field_key' => 'extras', 'is_required' => false, 'options' => [['label' => 'A', 'value' => 'A'], ['label' => 'B', 'value' => 'B']]],
                ]],
            ],
        ];

        $res = $this->putJson('/admin/forms/' . $form->id . '/schema', $schema)->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Updated Form Title', $form->fresh()->title);
        $this->assertSame(3, $form->fields()->count());
        $this->assertSame(2, $form->sections()->count());
        $fieldIds = \App\Models\FormField::withoutGlobalScopes()->where('form_id', $form->id)->pluck('id');
        $this->assertSame(4, \App\Models\FormFieldOption::withoutGlobalScopes()->whereIn('field_id', $fieldIds)->count());
        $this->assertSame(1, $form->conditions()->count());
        $this->assertSame('reason', $res->json('schema.sections.0.fields.1.field_key'));

        // Saving again with the same keys preserves ids and deletes removed fields.
        $schema['sections'][1]['fields'] = [];
        $this->putJson('/admin/forms/' . $form->id . '/schema', $schema)->assertOk();
        $this->assertSame(2, $form->fields()->count());
        $this->assertDatabaseMissing('form_fields', ['form_id' => $form->id, 'field_key' => 'extras']);

        // Publish, duplicate, preview.
        $this->postJson('/admin/forms/' . $form->id . '/publish')->assertOk()->assertJson(['ok' => true, 'status' => 'published']);
        $this->assertSame('published', $form->fresh()->status);
        $this->get('/admin/forms/' . $form->id . '/preview')->assertOk()->assertSee('Updated Form Title')->assertSee('Send it');

        $this->post('/admin/forms/' . $form->id . '/duplicate')->assertRedirect();
        $copy = FormSubmission::query()->get(); // no-op to keep import used
        $copies = \App\Models\Form::where('business_id', $business->id)->where('id', '!=', $form->id)->get();
        $this->assertCount(1, $copies);
        $this->assertSame('draft', $copies->first()->status);
        $this->assertSame(2, $copies->first()->fields()->count());

        // Save as template and create a new form from it.
        $this->post('/admin/forms/' . $form->id . '/templates', ['name' => 'My Reusable Template', 'description' => 'Reusable'])->assertRedirect();
        $template = \App\Models\FormTemplate::withoutGlobalScopes()->where('business_id', $business->id)->where('name', 'My Reusable Template')->firstOrFail();
        $this->post('/admin/forms/templates/' . $template->id . '/use', ['title' => 'From Template Form'])->assertRedirect();
        $fromTemplate = \App\Models\Form::where('business_id', $business->id)->where('title', 'From Template Form')->firstOrFail();
        $this->assertSame(2, $fromTemplate->fields()->count());

        // Unpublish + delete.
        $this->postJson('/admin/forms/' . $form->id . '/unpublish')->assertOk()->assertJson(['status' => 'draft']);
        $this->delete('/admin/forms/' . $form->id)->assertRedirect(route('admin.forms.index'));
        $this->assertSoftDeleted('forms', ['id' => $form->id]);
    }

    public function test_closed_or_draft_forms_cannot_be_viewed_or_submitted()
    {
        [$business] = $this->makeBusiness('Closed Co');
        $draft = $this->makeForm($business, $this->basicSchema(), false);
        $expired = $this->makeForm($business, $this->basicSchema(), true, ['expires_at' => now()->subDay()->toDateString()]);

        $this->get('/' . $business->slug . '/request/' . $draft->slug)->assertNotFound();

        $this->get('/' . $business->slug . '/request/' . $expired->slug)->assertOk()->assertSee('no longer accepting');
        $this->post('/' . $business->slug . '/request/' . $expired->slug, [
            'customer' => ['name' => 'Late Person', 'phone' => '+255799111222'],
            'fields' => ['request_type' => 'New'],
        ])->assertSessionHasErrors('form');
        $this->assertSame(0, FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->count());
    }
}
