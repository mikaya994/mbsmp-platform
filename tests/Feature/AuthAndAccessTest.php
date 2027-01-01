<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_areas()
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/super-admin')->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_username_and_is_redirected_by_role()
    {
        [$business, $admin] = $this->makeBusiness('Login Co');
        $super = $this->makeSuperAdmin();

        $this->post('/login', ['login' => $super->username, 'password' => 'SuperAdmin@123'])
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($super);
        $this->post('/logout');

        $this->post('/login', ['login' => $admin->username, 'password' => 'Admin@12345'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $admin->id]);
    }

    public function test_login_fails_for_wrong_password_and_inactive_accounts()
    {
        [$business, $admin] = $this->makeBusiness('Inactive Co');
        $admin->update(['status' => 'inactive']);

        $this->from('/login')->post('/login', ['login' => $admin->email, 'password' => 'Admin@12345'])
            ->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();

        $admin->update(['status' => 'active']);
        $this->from('/login')->post('/login', ['login' => $admin->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_accepts_username_in_any_case_and_pasted_password_with_spaces()
    {
        $super = $this->makeSuperAdmin();

        $this->post('/login', ['login' => strtoupper($super->username), 'password' => 'SuperAdmin@123'])
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($super);
        $this->post('/logout');

        $this->post('/login', ['login' => ' ' . $super->username . ' ', 'password' => '  SuperAdmin@123  '])
            ->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($super);
    }

    public function test_login_page_has_a_show_password_toggle()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="togglePassword"', false)
            ->assertSee('bi bi-eye', false);
    }

    public function test_login_is_throttled_after_repeated_failures()
    {
        [$business, $admin] = $this->makeBusiness('Throttle Co');

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['login' => $admin->email, 'password' => 'bad-password'])->assertSessionHasErrors('login');
        }
        $response = $this->from('/login')->post('/login', ['login' => $admin->email, 'password' => 'Admin@12345']);
        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_staff_access_is_limited_by_role_permissions_and_super_admin_is_blocked()
    {
        [$business, $admin] = $this->makeBusiness('Perm Co');
        $staff = $this->makeStaff($business, ['jobs.view']);

        $this->actingAs($staff);
        $this->get('/admin')->assertOk();
        $this->get('/admin/jobs')->assertOk();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/forms')->assertForbidden();
        $this->get('/super-admin')->assertForbidden();
        $this->get('/admin/submissions')->assertForbidden(); // no requests.view permission

        // Grant settings.manage via a second role and verify access opens up.
        $this->ensurePermissions();
        $role = \App\Models\Role::withoutGlobalScopes()->create(['business_id' => $business->id, 'name' => 'Settings Manager', 'slug' => 'settings-manager']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('slug', ['settings.manage'])->pluck('id'));
        $staff->roles()->attach($role->id);

        $this->get('/admin/settings')->assertOk();

        // Business admin still cannot enter the super admin console.
        $this->actingAs($admin)->get('/super-admin')->assertForbidden();
    }

    public function test_super_admin_can_access_console_but_not_business_admin_area()
    {
        $super = $this->makeSuperAdmin();
        $this->makeBusiness('Console Co');

        $this->actingAs($super);
        $this->get('/super-admin')->assertOk();
        $this->get('/super-admin/businesses')->assertOk();
        $this->get('/admin')->assertForbidden();
    }
}
