<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\EmailLog;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BusinessASeeder;
use Database\Seeders\BusinessBSeeder;
use Database\Seeders\BusinessCSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlatformSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ProductionDeliveryTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_demo_pages_banner_and_quick_logins_are_gone_even_with_the_legacy_flag_on(): void
    {
        config(['demo.enabled' => true]);
        PlatformSetting::set('demo_mode', '1', 'general');

        $this->get('/demo')->assertNotFound();
        $this->get('/demo/inbox')->assertNotFound();
        $this->post('/demo/login/business-admin')->assertNotFound();

        $this->get('/login')->assertOk()
            ->assertDontSee('DEMO MODE')
            ->assertDontSee('Quick test logins')
            ->assertDontSee('Demo guide')
            ->assertDontSee('demosuper')
            ->assertSee('Download Android app');

        $this->get('/')->assertOk()->assertDontSee('DEMO MODE');

        [$biz, $admin] = $this->makeBusiness('Banner Free Co');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('DEMO MODE')->assertDontSee('Demo guide');

        $super = $this->makeSuperAdmin();
        $this->actingAs($super)->get('/super-admin')->assertOk()
            ->assertDontSee('DEMO MODE')
            ->assertDontSee('Demo Environment');
        $this->actingAs($super)->get('/super-admin/demo')->assertNotFound();
    }

    public function test_production_seeder_cleans_sample_data_keeps_catalogue_and_creates_owner(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(PlatformSeeder::class);
        $this->seed(BusinessASeeder::class);
        $this->seed(BusinessBSeeder::class);
        $this->seed(BusinessCSeeder::class);

        $this->assertTrue(Business::withoutGlobalScopes()->where('is_demo', true)->exists());
        $this->assertGreaterThan(0, DB::table('form_submissions')->count());

        putenv('OWNER_EMAIL=owner@production.test');
        putenv('OWNER_USERNAME=owner');
        putenv('OWNER_PASSWORD=Owner#Initial2027');
        try {
            $this->seed(ProductionSeeder::class);
            $this->seed(ProductionSeeder::class); // idempotent
        } finally {
            putenv('OWNER_EMAIL');
            putenv('OWNER_USERNAME');
            putenv('OWNER_PASSWORD');
        }

        // Sample businesses dropped, catalogues kept and promoted to real active businesses.
        $this->assertSame(2, Business::withoutGlobalScopes()->count());
        $this->assertNull(Business::withoutGlobalScopes()->where('slug', 'lakeside-events-catering')->first());
        foreach (['applicationconnect-center', 'autocare-garage-car-hire'] as $slug) {
            $biz = Business::withoutGlobalScopes()->where('slug', $slug)->firstOrFail();
            $this->assertFalse((bool) $biz->is_demo);
            $this->assertSame('active', $biz->status);
            $this->assertTrue($biz->subscription_expires_at->isFuture());
        }
        $this->assertGreaterThan(0, DB::table('categories')->count());
        $this->assertGreaterThan(0, DB::table('services')->count());
        $this->assertGreaterThan(0, DB::table('forms')->count());
        $this->assertGreaterThan(0, DB::table('role_permissions')->count());

        // Every sample account, request, payment and log is gone.
        $this->assertSame(1, User::withTrashed()->count());
        foreach (['form_submissions', 'jobs', 'payments', 'income_transactions', 'expenses', 'customers', 'activity_logs', 'notifications', 'support_tickets'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "Table {$table} should be empty in production");
        }
        $this->assertSame('0', PlatformSetting::get('demo_mode', '1'));

        // The owner is a real Super Admin who must change the initial password on first login.
        $owner = User::withTrashed()->firstOrFail();
        $this->assertSame('owner@production.test', $owner->email);
        $this->assertSame('owner', $owner->username);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $owner->role);
        $this->assertTrue($owner->must_change_password);
        $this->assertFalse((bool) $owner->is_demo);
        $this->assertTrue(Hash::check('Owner#Initial2027', $owner->password));
    }

    public function test_owner_is_forced_to_change_the_initial_password_before_using_the_console(): void
    {
        $owner = User::create([
            'name' => 'Platform Super Admin', 'email' => 'owner@production.test', 'username' => 'superadmin',
            'password' => Hash::make('Initial#Pass2027'), 'role' => User::ROLE_SUPER_ADMIN, 'status' => 'active',
            'must_change_password' => true,
        ]);

        $this->post('/login', ['login' => 'superadmin', 'password' => 'Initial#Pass2027'])->assertRedirect(route('superadmin.dashboard'));
        $this->get('/super-admin')->assertRedirect(route('superadmin.account.password.edit'));
        $this->get('/super-admin/businesses')->assertRedirect(route('superadmin.account.password.edit'));

        $this->put('/super-admin/account/password', [
            'current_password' => 'Initial#Pass2027',
            'password' => 'BrandNew#Pass2027',
            'password_confirmation' => 'BrandNew#Pass2027',
        ])->assertRedirect(route('superadmin.dashboard'));

        $owner->refresh();
        $this->assertFalse($owner->must_change_password);
        $this->assertTrue(Hash::check('BrandNew#Pass2027', $owner->password));
        $this->get('/super-admin')->assertOk()->assertDontSee('DEMO MODE');
    }

    public function test_super_admin_mail_log_shows_security_codes_and_is_restricted(): void
    {
        [$biz, $admin] = $this->makeBusiness('Mail Log Co');
        $super = $this->makeSuperAdmin();

        $this->post('/forgot-password', ['email' => $admin->email])->assertRedirect();
        $mail = EmailLog::where('to_email', $admin->email)->where('event', 'password_reset_otp')->firstOrFail();
        preg_match('/\b(\d{6})\b/', $mail->body, $m);

        $this->actingAs($super)->get('/super-admin/mail-log')->assertOk()
            ->assertSee('Email Log')
            ->assertSee($admin->email)
            ->assertSee($m[1]);

        $this->actingAs($admin)->get('/super-admin/mail-log')->assertForbidden();
    }

    public function test_android_apk_is_published_for_download(): void
    {
        $this->assertFileExists(public_path('downloads/mbsmp-android.apk'));

        $response = $this->get('/download/android');
        $response->assertOk();
        $this->assertStringContainsString('application/vnd.android.package-archive', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('mbsmp-android.apk', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_home_alias_redirects_guests_to_landing_and_users_to_their_dashboard(): void
    {
        $this->get('/home')->assertRedirect('/');

        [$biz, $admin] = $this->makeBusiness('Home Alias Co');
        $this->actingAs($admin)->get('/home')->assertRedirect(route('admin.dashboard'));

        $super = $this->makeSuperAdmin();
        $this->actingAs($super)->get('/home')->assertRedirect(route('superadmin.dashboard'));
    }

    public function test_signed_in_user_opening_login_is_sent_to_dashboard_not_home_404(): void
    {
        [$biz, $admin] = $this->makeBusiness('Login Redirect Co');
        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));

        $super = $this->makeSuperAdmin();
        $this->actingAs($super)->get('/login')->assertRedirect(route('superadmin.dashboard'));
    }
}
