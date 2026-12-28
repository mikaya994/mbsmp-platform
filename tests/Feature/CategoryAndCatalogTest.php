<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FormSubmission;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CategoryAndCatalogTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_nested_categories_can_be_created_to_multiple_levels()
    {
        [$business, $admin] = $this->makeBusiness('Tree Co');
        $this->actingAs($admin);

        $this->post('/admin/categories', ['name' => 'Stationery'])->assertRedirect();
        $l1 = Category::where('business_id', $business->id)->where('name', 'Stationery')->firstOrFail();

        $this->post('/admin/categories', ['name' => 'Printing', 'parent_id' => $l1->id])->assertRedirect();
        $l2 = Category::where('name', 'Printing')->firstOrFail();
        $this->assertSame($l1->id, $l2->parent_id);

        $this->post('/admin/categories', ['name' => 'Color Printing', 'parent_id' => $l2->id])->assertRedirect();
        $l3 = Category::where('name', 'Color Printing')->firstOrFail();
        $this->assertSame($l2->id, $l3->parent_id);

        $this->get('/admin/categories')->assertOk()->assertSee('Stationery')->assertSee('Printing')->assertSee('Color Printing');
        $this->get('/' . $business->slug . '/categories')->assertOk()->assertSee('Stationery');
        $this->get('/' . $business->slug . '/category/' . $l1->slug)->assertOk()->assertSee('Printing');

        // Moving a category under its own descendant is rejected.
        $this->put('/admin/categories/' . $l1->id, ['name' => 'Stationery', 'parent_id' => $l3->id])->assertSessionHasErrors('parent_id');
        $this->assertNull($l1->fresh()->parent_id);
    }

    public function test_categories_can_be_updated_toggled_and_reordered()
    {
        [$business, $admin] = $this->makeBusiness('Order Co');
        $a = $this->makeCategory($business, 'Alpha');
        $b = $this->makeCategory($business, 'Beta');
        $c = $this->makeCategory($business, 'Gamma');
        $this->actingAs($admin);

        $this->put('/admin/categories/' . $a->id, [
            'name' => 'Alpha Updated', 'description' => 'New description', 'is_active' => 1, 'is_visible' => 1, 'sort_order' => 3,
        ])->assertRedirect();
        $this->assertSame('Alpha Updated', $a->fresh()->name);
        $this->assertSame('New description', $a->fresh()->description);

        $this->postJson('/admin/categories/reorder', ['items' => [
            ['id' => $a->id, 'sort_order' => 2], ['id' => $b->id, 'sort_order' => 0], ['id' => $c->id, 'sort_order' => 1],
        ]])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(2, $a->fresh()->sort_order);
        $this->assertSame(0, $b->fresh()->sort_order);

        $this->postJson('/admin/categories/' . $a->id . '/toggle', ['field' => 'is_visible'])->assertOk()->assertJsonPath('is_visible', false);
        $this->assertFalse($a->fresh()->is_visible);
        $this->get('/' . $business->slug . '/categories')->assertDontSee('Alpha Updated');
        $this->postJson('/admin/categories/' . $a->id . '/toggle', ['field' => 'is_visible'])->assertJsonPath('is_visible', true);
        $this->get('/' . $business->slug . '/categories')->assertSee('Alpha Updated');
    }

    public function test_deleting_a_category_is_blocked_with_children_and_soft_deletes_otherwise()
    {
        [$business, $admin] = $this->makeBusiness('Safe Co');
        $parent = $this->makeCategory($business, 'Parent');
        $child = $this->makeCategory($business, 'Child', $parent);
        $service = Service::create([
            'business_id' => $business->id, 'category_id' => $child->id, 'name' => 'Child Service', 'slug' => 'child-service',
            'price' => 1000, 'is_active' => true,
        ]);
        $form = $this->makeForm($business, $this->basicSchema(), true, ['category_id' => $child->id]);
        $submission = \App\Services\FormEngine::submit($form, $business, \Illuminate\Http\Request::create('/x', 'POST', [
            'customer' => ['name' => 'History Person', 'phone' => '+255788000111'],
            'fields' => ['request_type' => 'New'],
        ]));

        $this->actingAs($admin);
        $this->from('/admin/categories')->delete('/admin/categories/' . $parent->id)->assertSessionHasErrors('category');
        $this->assertNotSoftDeleted('categories', ['id' => $parent->id]);

        $this->delete('/admin/categories/' . $child->id)->assertRedirect();
        $this->assertSoftDeleted('categories', ['id' => $child->id]);
        // Historical records preserved.
        $this->assertDatabaseHas('services', ['id' => $service->id]);
        $this->assertDatabaseHas('form_submissions', ['id' => $submission->id]);
        $this->assertNotNull(FormSubmission::withoutGlobalScopes()->find($submission->id));
    }

    public function test_services_crud_and_form_link()
    {
        [$business, $admin] = $this->makeBusiness('Service Co');
        $category = $this->makeCategory($business, 'Graphics');
        $form = $this->makeForm($business, $this->basicSchema(), true);
        $this->actingAs($admin);

        $this->post('/admin/services', [
            'name' => 'Logo Design', 'category_id' => $category->id, 'description' => 'Custom logo', 'price' => 75000,
            'icon' => 'bi-brush', 'form_id' => $form->id, 'is_active' => 1, 'is_featured' => 1, 'sort_order' => 1,
        ])->assertRedirect(route('admin.services.index'));
        $service = Service::where('business_id', $business->id)->where('name', 'Logo Design')->firstOrFail();
        $this->assertSame($form->id, $service->form_id);
        $this->assertTrue($service->is_featured);

        $this->put('/admin/services/' . $service->id, [
            'name' => 'Logo Design Pro', 'category_id' => $category->id, 'price' => 90000, 'is_active' => 1, 'form_id' => $form->id,
        ])->assertRedirect();
        $this->assertSame('Logo Design Pro', $service->fresh()->name);
        $this->assertSame('90000.00', $service->fresh()->price);

        $this->get('/' . $business->slug . '/service/' . $service->fresh()->slug)->assertOk()->assertSee('Logo Design Pro')->assertSee('90,000.00');

        $this->delete('/admin/services/' . $service->id)->assertRedirect();
        $this->assertSoftDeleted('services', ['id' => $service->id]);
    }
}
