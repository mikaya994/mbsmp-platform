<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\EmailLog;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    /** Minimal demo world: one demo business, admin, staff, demo super admin and one production business. */
    private function makeDemoWorld(): array
    {
        $this->ensurePermissions();

        $demoSuper = User::create([
            'name' => 'Demo Super Admin', 'email' => 'demo.super@mbsmp.test', 'username' => 'demosuper',
            'password' => Hash::make('Demo@2026'), 'role' => User::ROLE_SUPER_ADMIN, 'status' => 'active', 'is_demo' => true,
        ]);

        [$demoBiz, $demoAdmin] = $this->makeBusiness('ApplicationConnect Center', [
            'admin_email' => 'admin@applicationconnect.test', 'admin_username' => 'accadmin',
        ], ['is_demo' => true, 'password' => Hash::make('Admin@12345')]);
        $demoBiz->forceFill(['is_demo' => true])->save();

        $demoStaff = $this->makeStaff($demoBiz, [], [
            'email' => 'staff@applicationconnect.test', 'username' => 'accstaff',
            'password' => Hash::make('Staff@12345'), 'is_demo' => true,
        ]);

        [$prodBiz, $prodAdmin] = $this->makeBusiness('Production Records Ltd');

        return [$demoBiz, $demoAdmin, $demoStaff, $demoSuper, $prodBiz, $prodAdmin];
    }

    public function test_public_demo_page_quick_logins_banner_and_role_separation(): void
    {
        config(['demo.enabled' => true]);
        [$demoBiz, $demoAdmin, $demoStaff, $demoSuper, $prodBiz] = $this->makeDemoWorld();

        $this->get('/demo')->assertOk()
            ->assertSee('DEMO MODE')
            ->assertSee('demosuper')->assertSee('Demo@2026')
            ->assertSee('accadmin')->assertSee('Admin@12345')
            ->assertSee('accstaff')->assertSee('Staff@12345')
            ->assertSee('ApplicationConnect Center');

        // One-click business admin login lands on the business dashboard with the demo label.
        $this->post('/demo/login/business-admin')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($demoAdmin);
        $this->get('/admin')->assertOk()->assertSee('DEMO MODE');
        $this->get('/admin/finance/cashbook')->assertOk(); // demo admin can explore finance
        $this->post('/logout');

        // Staff login works and is restricted (no super-admin console).
        $this->post('/demo/login/staff')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($demoStaff);
        $this->get('/super-admin/users')->assertForbidden();
        $this->post('/logout');

        // Demo Super Admin login only sees demo businesses/users, never production records.
        $this->post('/demo/login/super-admin')->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($demoSuper);
        $this->get('/super-admin/businesses')->assertOk()->assertSee('ApplicationConnect Center')->assertDontSee('Production Records Ltd');
        $this->get('/super-admin/businesses/' . $prodBiz->id)->assertNotFound();
        $this->get('/super-admin/users')->assertOk()->assertSee('accadmin')->assertDontSee('admin-production-records-ltd.test');
        $this->get('/super-admin/demo')->assertOk()->assertSee('Reset Demo Data');
    }

    public function test_demo_accounts_cannot_delete_or_change_critical_settings(): void
    {
        config(['demo.enabled' => true]);
        [$demoBiz, $demoAdmin, , $demoSuper] = $this->makeDemoWorld();
        $category = $this->makeCategory($demoBiz, 'Protected Demo Category');

        $this->actingAs($demoAdmin)->delete('/admin/categories/' . $category->id)->assertForbidden();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->actingAs($demoAdmin)->get('/admin/settings')->assertOk();
        $this->actingAs($demoAdmin)->put('/admin/settings', ['currency' => 'USD'])->assertForbidden();
        $this->assertSame('TSh', $demoBiz->settings->fresh()->currency);

        $this->actingAs($demoSuper)->get('/super-admin/settings')->assertOk();
        $this->actingAs($demoSuper)->put('/super-admin/settings', [
            'platform_name' => 'Hacked', 'default_currency' => 'USD',
        ])->assertForbidden();
        $this->assertSame('MBSMP', \App\Models\PlatformSetting::get('platform_name', 'MBSMP'));

        // Normal exploration still works for demo users (e.g. creating a category).
        $this->actingAs($demoAdmin)->post('/admin/categories', [
            'name' => 'New Demo Category', 'slug' => 'new-demo-category', 'is_active' => 1, 'is_visible' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['business_id' => $demoBiz->id, 'name' => 'New Demo Category']);
    }

    public function test_reset_demo_data_is_super_admin_only_and_preserves_production_records(): void
    {
        config(['demo.enabled' => true]);
        $this->seed(PermissionSeeder::class);
        $this->seed(PlatformSeeder::class);

        $realSuper = User::where('email', 'superadmin@mbsmp.test')->firstOrFail();
        [$prodBiz, $prodAdmin] = $this->makeBusiness('Real Production Co');
        $prodCategory = $this->makeCategory($prodBiz, 'Production Only Category');
        $demoAdmin = User::create([
            'name' => 'Temp Demo Admin', 'email' => 'temp-demo-admin@test.local', 'username' => 'tempdemo',
            'password' => Hash::make('Admin@12345'), 'role' => User::ROLE_BUSINESS_ADMIN,
            'business_id' => $prodBiz->id, 'status' => 'active', 'is_demo' => true,
        ]);

        // Business admin / staff cannot call Reset Demo Data.
        $this->actingAs($prodAdmin)->post('/super-admin/demo/reset', ['confirm' => 'RESET'])->assertForbidden();
        $this->actingAs($demoAdmin)->post('/super-admin/demo/reset', ['confirm' => 'RESET'])->assertForbidden();

        // Super Admin must confirm by typing RESET.
        $this->actingAs($realSuper)->post('/super-admin/demo/reset', ['confirm' => 'yes'])
            ->assertSessionHasErrors('confirm');

        $this->actingAs($realSuper)->post('/super-admin/demo/reset', ['confirm' => 'RESET'])
            ->assertRedirect(route('superadmin.demo.index'))
            ->assertSessionHas('success');

        // Demo businesses restored from seeders with sample services/submissions.
        $this->assertTrue(Business::where('slug', 'applicationconnect-center')->where('is_demo', true)->exists());
        $this->assertTrue(Business::where('slug', 'autocare-garage-car-hire')->where('is_demo', true)->exists());
        $this->assertGreaterThan(0, \App\Models\Service::withoutGlobalScopes()
            ->where('business_id', Business::where('slug', 'applicationconnect-center')->value('id'))->count());
        $this->assertTrue(User::where('email', 'demo.super@mbsmp.test')->where('is_demo', true)->exists());

        // Non-demo production business and its records are untouched.
        $this->assertDatabaseHas('businesses', ['id' => $prodBiz->id, 'name' => 'Real Production Co', 'is_demo' => false]);
        $this->assertDatabaseHas('categories', ['id' => $prodCategory->id, 'business_id' => $prodBiz->id]);
        $this->assertDatabaseHas('users', ['id' => $prodAdmin->id]);

        // Demo super admin can sign in with the documented credentials.
        $this->post('/logout');
        $this->post('/login', ['login' => 'demosuper', 'password' => 'Demo@2026'])
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_demo_inbox_shows_security_emails_and_otp_codes(): void
    {
        config(['demo.enabled' => true]);
        [, $demoAdmin] = $this->makeDemoWorld();

        $this->post('/forgot-password', ['email' => $demoAdmin->email])->assertRedirect();
        $mail = EmailLog::where('to_email', $demoAdmin->email)->where('event', 'password_reset_otp')->firstOrFail();
        preg_match('/\b(\d{6})\b/', $mail->body, $m);

        $this->get('/demo/inbox')->assertOk()
            ->assertSee('Demo Email Inbox')
            ->assertSee($demoAdmin->email)
            ->assertSee($m[1]);
    }

    public function test_demo_pages_are_hidden_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);
        $this->get('/demo')->assertNotFound();
        $this->get('/demo/inbox')->assertNotFound();
        $this->post('/demo/login/business-admin')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Quick test logins');
    }
}
