<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FormSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function tenantWithData(string $name): array
    {
        [$business, $admin] = $this->makeBusiness($name);
        $category = $this->makeCategory($business, $name . ' Category');
        $form = $this->makeForm($business, $this->basicSchema(), true, ['category_id' => $category->id, 'title' => $name . ' Form']);
        $submission = \App\Services\FormEngine::submit($form, $business, \Illuminate\Http\Request::create('/x', 'POST', [
            'customer' => ['name' => 'Customer ' . $name, 'phone' => '+2557' . random_int(10000000, 99999999)],
            'fields' => ['request_type' => 'New', 'notes' => 'hello'],
        ]));
        $submission->load('job');

        return [$business, $admin, $category, $form, $submission];
    }

    public function test_lists_and_counts_are_scoped_to_the_logged_in_business()
    {
        [$bizA, $adminA, $catA, $formA, $subA] = $this->tenantWithData('Alpha');
        [$bizB, $adminB, $catB, $formB, $subB] = $this->tenantWithData('Beta');

        $this->actingAs($adminA);
        $this->get('/admin/categories')->assertOk()->assertSee('Alpha Category')->assertDontSee('Beta Category');
        $this->get('/admin/submissions')->assertOk()->assertSee($subA->reference_no)->assertDontSee($subB->reference_no);
        $this->get('/admin/forms')->assertOk()->assertSee('Alpha Form')->assertDontSee('Beta Form');
        $this->get('/admin/jobs')->assertOk()->assertSee($subA->reference_no)->assertDontSee($subB->reference_no);
        $this->get('/admin/customers')->assertOk()->assertSee('Customer Alpha')->assertDontSee('Customer Beta');
    }

    public function test_direct_access_to_another_business_records_returns_404()
    {
        [$bizA, $adminA] = $this->tenantWithData('Astra');
        [$bizB, $adminB, $catB, $formB, $subB] = $this->tenantWithData('Boreal');

        $this->actingAs($adminA);
        $this->get('/admin/submissions/' . $subB->id)->assertNotFound();
        $this->get('/admin/jobs/' . $subB->job->id)->assertNotFound();
        $this->get('/admin/forms/' . $formB->id . '/builder')->assertNotFound();
        $this->get('/admin/forms/' . $formB->id . '/preview')->assertNotFound();
        $this->putJson('/admin/forms/' . $formB->id . '/schema', ['title' => 'Hacked', 'sections' => []])->assertNotFound();
        $this->post('/admin/forms/' . $formB->id . '/publish')->assertNotFound();
        $this->put('/admin/categories/' . $catB->id, ['name' => 'Hacked'])->assertNotFound();
        $this->delete('/admin/categories/' . $catB->id)->assertNotFound();
        $this->post('/admin/categories/' . $catB->id . '/toggle', ['field' => 'is_active'])->assertNotFound();
        $this->get('/admin/customers/' . $subB->customer_id)->assertNotFound();
        $this->get('/admin/payments/999999/edit')->assertNotFound();

        $this->assertDatabaseHas('categories', ['id' => $catB->id, 'name' => 'Boreal Category']);
        $this->assertDatabaseHas('forms', ['id' => $formB->id, 'title' => 'Boreal Form']);
    }

    public function test_a_business_cannot_assign_work_to_another_business_staff()
    {
        [$bizA, $adminA, , , $subA] = $this->tenantWithData('Cedar');
        [$bizB] = $this->tenantWithData('Dune');
        $staffB = $this->makeStaff($bizB, ['jobs.view']);

        $this->actingAs($adminA);
        $this->from('/admin/submissions/' . $subA->id)
            ->post('/admin/submissions/' . $subA->id . '/assign', ['assigned_to' => $staffB->id])
            ->assertSessionHasErrors('assigned_to');

        $this->assertNull($subA->job->fresh()->assigned_to);
    }

    public function test_business_cannot_use_another_businesses_category_as_parent_or_form_category()
    {
        [$bizA, $adminA] = $this->tenantWithData('Ember');
        [$bizB, $adminB, $catB, $formB] = $this->tenantWithData('Frost');

        $this->actingAs($adminA);
        $this->post('/admin/categories', ['name' => 'Sneaky', 'parent_id' => $catB->id])->assertSessionHasErrors('parent_id');
        $this->post('/admin/services', ['name' => 'Sneaky Service', 'category_id' => $catB->id])->assertSessionHasErrors('category_id');
        $foreignJob = \App\Models\Job::withoutGlobalScopes()->where('business_id', $bizB->id)->firstOrFail();
        $this->post('/admin/payments', [
            'job_id' => $foreignJob->id, 'amount_paid' => 10, 'method' => 'cash', 'payment_date' => now()->toDateString(),
        ])->assertSessionHasErrors('job_id');

        $this->assertDatabaseMissing('categories', ['name' => 'Sneaky']);
        $this->assertDatabaseMissing('services', ['name' => 'Sneaky Service']);
    }

    public function test_public_submissions_are_attached_to_the_correct_business_only()
    {
        [$bizA, $adminA, , $formA] = $this->tenantWithData('Gale');
        [$bizB] = $this->tenantWithData('Harbor');

        $beforeB = FormSubmission::withoutGlobalScopes()->where('business_id', $bizB->id)->count();
        $this->post('/' . $bizA->slug . '/request/' . $formA->slug, [
            'customer' => ['name' => 'Public User', 'phone' => '+255711223344'],
            'fields' => ['request_type' => 'New', 'notes' => 'via public site'],
        ])->assertRedirect();

        $this->assertSame(1, FormSubmission::withoutGlobalScopes()->where('business_id', $bizA->id)->where('customer_phone', '+255711223344')->count());
        $this->assertSame($beforeB, FormSubmission::withoutGlobalScopes()->where('business_id', $bizB->id)->count());
        $this->assertSame(1, Customer::withoutGlobalScopes()->where('business_id', $bizA->id)->where('phone', '+255711223344')->count());
        $this->assertSame(0, Customer::withoutGlobalScopes()->where('business_id', $bizB->id)->where('phone', '+255711223344')->count());
    }
}
