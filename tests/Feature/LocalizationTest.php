<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Services\FormEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function makeService($business, string $name, array $extra = []): Service
    {
        $category = $this->makeCategory($business, $name . ' Cat');

        return Service::create(array_merge([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'is_active' => true,
        ], $extra));
    }

    public function test_guests_can_switch_language_and_preference_is_remembered_in_session_and_cookie()
    {
        $response = $this->get('/language/sw?redirect=' . urlencode('/login'));
        $response->assertRedirect('/login');
        $response->assertSessionHas('locale', 'sw');
        $response->assertCookie('locale', 'sw');

        // The very next request in the same session renders the Swahili login screen.
        $this->get('/login')->assertOk()->assertSee('Karibu tena')->assertSee('Lugha');

        // A fresh request without a session but with the cookie stays in Kiswahili.
        $this->flushSession();
        $this->withCookie('locale', 'sw')->get('/login')->assertOk()->assertSee('Karibu tena');

        // Unsupported locales are rejected and external redirects are ignored.
        $this->get('/language/fr')->assertNotFound();
        $evil = $this->get('/language/en?redirect=' . urlencode('https://evil.example/phish'));
        $this->assertStringNotContainsString('evil.example', $evil->headers->get('location'));
    }

    public function test_switching_language_keeps_users_signed_in_and_saves_their_preference()
    {
        [$business, $admin] = $this->makeBusiness('Lugha Co');

        $this->actingAs($admin)->get('/language/sw?redirect=' . urlencode('/admin/account'));
        $this->assertAuthenticated();
        $this->assertSame('sw', $admin->fresh()->locale);

        $this->get('/admin/account')->assertOk()->assertSee('Akaunti Yangu')->assertSee('Lugha');

        // The Swahili preference follows the user into the finance navigation and pages.
        $this->get('/admin/finance/income')->assertOk()->assertSee('Mapato ya Kila Siku');

        // Switching back to English updates the saved preference without logging out.
        $this->get('/language/en?redirect=' . urlencode('/admin/account'))->assertRedirect('/admin/account');
        $this->assertAuthenticated();
        $this->assertSame('en', $admin->fresh()->locale);
        $this->get('/admin/account')->assertOk()->assertSee('My Account');
    }

    public function test_login_saves_the_language_chosen_on_the_login_form()
    {
        [$business, $admin] = $this->makeBusiness('Login Lang Co');
        $admin->update(['locale' => null]);

        $this->post('/login', [
            'login' => $admin->email, 'password' => 'Admin@12345', 'locale' => 'sw',
        ])->assertRedirect('/admin');

        $this->assertAuthenticated();
        $this->assertSame('sw', $admin->fresh()->locale);
        $this->get('/admin')->assertOk()->assertSee('Dashibodi')->assertSee('Fedha');
    }

    public function test_validation_messages_are_translated_to_kiswahili()
    {
        [$business, $admin] = $this->makeBusiness('Validation Co');
        $admin->update(['locale' => 'sw']);

        $this->actingAs($admin)->from('/admin/finance/income/create')
            ->post('/admin/finance/income', ['amount' => 'abc', 'payment_method' => 'cash'])
            ->assertSessionHasErrors(['service_id', 'amount']);

        $errors = session('errors')->getBag('default');
        $this->assertStringContainsString('Sehemu ya huduma inahitajika', $errors->first('service_id'));
        $this->assertStringContainsString('Lazima kiasi iwe namba', $errors->first('amount'));
    }

    public function test_dynamic_content_uses_swahili_when_provided_and_falls_back_without_breaking()
    {
        [$business, $admin] = $this->makeBusiness('Bilingual Co');
        $bilingual = $this->makeService($business, 'Printing', ['name_sw' => 'Uchapishaji']);
        $englishOnly = $this->makeService($business, 'Binding');

        $this->assertSame('Uchapishaji', $bilingual->localized('name', 'sw'));
        $this->assertSame('Binding', $englishOnly->localized('name', 'sw'));
        $this->assertSame('Printing', $bilingual->localized('name', 'en'));

        // The public service page follows the visitor's language and never breaks on missing translations.
        $this->withCookie('locale', 'sw')->get('/' . $business->slug . '/service/' . $bilingual->slug)->assertOk()->assertSee('Uchapishaji');
        $this->withCookie('locale', 'sw')->get('/' . $business->slug . '/service/' . $englishOnly->slug)->assertOk()->assertSee('Binding');
        $this->withCookie('locale', 'en')->get('/' . $business->slug . '/service/' . $bilingual->slug)->assertOk()->assertSee('Printing');

        // Business admins can save the Swahili name through the service form.
        $this->actingAs($admin)->put('/admin/services/' . $englishOnly->id, [
            'category_id' => $englishOnly->category_id, 'name' => 'Binding', 'name_sw' => 'Kufunga', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('Kufunga', $englishOnly->fresh()->localized('name', 'sw'));
    }

    public function test_forms_store_and_export_swahili_labels_and_render_them_on_public_forms()
    {
        [$business, $admin] = $this->makeBusiness('Form Lang Co');
        $form = $this->makeForm($business, ['sections' => [[
            'title' => 'Details', 'title_sw' => 'Maelezo',
            'fields' => [[
                'type' => 'dropdown', 'label' => 'Request type', 'label_sw' => 'Aina ya ombi', 'field_key' => 'request_type', 'is_required' => true,
                'placeholder' => 'Choose one', 'placeholder_sw' => 'Chagua moja',
                'options' => [['label' => 'New', 'label_sw' => 'Mpya', 'value' => 'New'], ['label' => 'Verification', 'label_sw' => 'Uthibitishaji', 'value' => 'Verification']],
            ]],
        ]]], true, ['title_sw' => 'Fomu ya Maombi', 'submit_label_sw' => 'Tuma Ombi']);

        $field = $form->fields()->firstOrFail();
        $this->assertSame('Aina ya ombi', $field->label_sw);
        $this->assertSame('Chagua moja', $field->placeholder_sw);
        $this->assertSame('Mpya', $field->options()->first()->label_sw);
        $this->assertSame('Maelezo', $form->sections()->first()->title_sw);

        $schema = FormEngine::exportSchema($form);
        $this->assertSame('Aina ya ombi', $schema['sections'][0]['fields'][0]['label_sw']);
        $this->assertSame('Maelezo', $schema['sections'][0]['title_sw']);
        $this->assertSame('Fomu ya Maombi', $schema['title_sw']);

        // Public form in Kiswahili shows the translated title, labels and options.
        $this->withCookie('locale', 'sw')->get('/' . $business->slug . '/request/' . $form->slug)
            ->assertOk()->assertSee('Fomu ya Maombi')->assertSee('Aina ya ombi')->assertSee('Mpya')->assertSee('Tuma Ombi');

        // In English the base content is used.
        $this->withCookie('locale', 'en')->get('/' . $business->slug . '/request/' . $form->slug)
            ->assertOk()->assertSee('Request type')->assertSee('Verification')->assertDontSee('Aina ya ombi');
    }

    public function test_public_tracking_page_and_swahili_report_labels_render()
    {
        [$business, $admin] = $this->makeBusiness('Track Lang Co');
        $this->get('/' . $business->slug . '/track')->assertOk()->assertSee('Track Your Request');
        $this->withCookie('locale', 'sw')->get('/' . $business->slug . '/track')->assertOk()->assertSee('Fuatilia Ombi Lako');

        $this->actingAs($admin)->get('/language/sw?redirect=' . urlencode('/admin/finance/reports'));
        $this->get('/admin/finance/reports')->assertOk()->assertSee('Faida ya uendeshaji')->assertSee('Ununuzi wa stoo na bidhaa');
    }
}
