<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\FormSubmission;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_expired_business_is_restricted_but_data_is_preserved()
    {
        [$business, $admin] = $this->makeBusiness('Expired Co', ['subscription_expires_at' => now()->subDays(2)->toDateString()]);
        $category = $this->makeCategory($business, 'Preserved Category');
        $form = $this->makeForm($business, $this->basicSchema(), true);

        $this->actingAs($admin);
        $response = $this->get('/admin');
        $response->assertStatus(403)->assertSee('subscription expired');
        $this->assertSame('expired', $business->fresh()->status);

        auth()->logout();
        $this->get('/' . $business->slug)->assertOk()->assertSee('temporarily');
        $this->get('/' . $business->slug . '/request/' . $form->slug)->assertOk()->assertSee('temporarily');

        $this->post('/' . $business->slug . '/request/' . $form->slug, [
            'customer' => ['name' => 'Blocked User', 'phone' => '+255799000111'],
            'fields' => ['request_type' => 'New'],
        ])->assertRedirect('/' . $business->slug);
        $this->assertSame(0, FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->count());

        // Records remain untouched.
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Preserved Category']);
        $this->assertDatabaseHas('forms', ['id' => $form->id]);
    }

    public function test_super_admin_can_extend_or_reactivate_and_history_is_recorded()
    {
        [$business, $admin] = $this->makeBusiness('Renew Co', ['subscription_expires_at' => now()->subDays(5)->toDateString()]);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->post('/super-admin/businesses/' . $business->id . '/extend', [
            'expires_at' => now()->addMonths(6)->toDateString(),
            'action' => 'reactivated',
            'note' => 'Renewal paid',
        ])->assertRedirect();

        $business->refresh();
        $this->assertSame('active', $business->status);
        $this->assertTrue($business->subscription_expires_at->isFuture());
        $this->assertSame(2, BusinessSubscription::where('business_id', $business->id)->count());
        $this->assertDatabaseHas('business_subscriptions', ['business_id' => $business->id, 'action' => 'reactivated', 'note' => 'Renewal paid', 'performed_by' => $super->id]);
        $this->assertTrue(Notification::where('business_id', $business->id)->where('type', 'subscription_reactivated')->exists());

        // The admin can now open the dashboard again.
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_extend_rejects_a_date_not_after_current_expiry()
    {
        [$business] = $this->makeBusiness('No Shorten Co', ['subscription_expires_at' => now()->addMonths(3)->toDateString()]);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->from('/super-admin/businesses/' . $business->id)
            ->post('/super-admin/businesses/' . $business->id . '/extend', [
                'expires_at' => now()->addMonth()->toDateString(),
                'action' => 'extended',
            ])->assertSessionHasErrors('expires_at');

        $this->assertSame(1, BusinessSubscription::where('business_id', $business->id)->count());
    }

    public function test_suspend_and_activate_control_dashboard_and_public_site()
    {
        [$business, $admin] = $this->makeBusiness('Suspend Co');
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->post('/super-admin/businesses/' . $business->id . '/suspend', ['note' => 'Policy issue']);
        $this->assertSame('suspended', $business->fresh()->status);

        $this->actingAs($admin)->get('/admin')->assertStatus(403)->assertSee('suspended');
        auth()->logout();
        $this->get('/' . $business->slug)->assertOk()->assertSee('unavailable');

        $this->actingAs($super)->post('/super-admin/businesses/' . $business->id . '/activate');
        $this->assertSame('active', $business->fresh()->status);
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_scheduled_command_expires_due_subscriptions_and_notifies_admins()
    {
        [$business, $admin] = $this->makeBusiness('Due Co');
        // Force the expiry into the past without running the middleware sync.
        Business::where('id', $business->id)->update(['subscription_expires_at' => now()->subDay()->toDateString(), 'status' => 'active']);

        $this->artisan('subscriptions:check')->assertExitCode(0);

        $this->assertSame('expired', $business->fresh()->status);
        $this->assertTrue(Notification::where('business_id', $business->id)->where('user_id', $admin->id)->where('type', 'subscription_expired')->exists());
        $this->assertDatabaseHas('activity_logs', ['business_id' => $business->id, 'action' => 'business.expired']);
    }

    public function test_super_admin_registers_a_business_with_admin_account_and_starter_roles()
    {
        $super = $this->makeSuperAdmin();
        $this->ensurePermissions();

        $response = $this->actingAs($super)->post('/super-admin/businesses', [
            'name' => 'New Horizons Ltd',
            'email' => 'info@newhorizons.test',
            'phone' => '+255711000111',
            'address' => 'Upanga',
            'subscription_starts_at' => now()->toDateString(),
            'subscription_expires_at' => now()->addYear()->toDateString(),
            'status' => 'active',
            'admin_name' => 'New Admin',
            'admin_email' => 'admin@newhorizons.test',
            'admin_username' => 'newadmin',
            'admin_password' => 'Secret@12345',
            'admin_password_confirmation' => 'Secret@12345',
            'starter_roles' => 1,
        ]);

        $business = Business::where('slug', 'new-horizons-ltd')->firstOrFail();
        $response->assertRedirect(route('superadmin.businesses.show', $business));

        $admin = User::where('email', 'admin@newhorizons.test')->firstOrFail();
        $this->assertSame(User::ROLE_BUSINESS_ADMIN, $admin->role);
        $this->assertSame($business->id, $admin->business_id);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Secret@12345', $admin->password));
        $this->assertNotNull($business->settings);
        $this->assertNotNull($business->branding);
        $this->assertSame(2, Role::withoutGlobalScopes()->where('business_id', $business->id)->count());
        $this->assertDatabaseHas('business_subscriptions', ['business_id' => $business->id, 'action' => 'created']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'business.created', 'business_id' => $business->id]);

        // Duplicate admin email is rejected.
        $this->actingAs($super)->post('/super-admin/businesses', [
            'name' => 'Dup Co', 'email' => 'dup@test.local',
            'subscription_starts_at' => now()->toDateString(), 'subscription_expires_at' => now()->addMonth()->toDateString(), 'status' => 'active',
            'admin_name' => 'Dup', 'admin_email' => 'admin@newhorizons.test', 'admin_username' => 'dupuser',
            'admin_password' => 'Secret@12345', 'admin_password_confirmation' => 'Secret@12345',
        ])->assertSessionHasErrors('admin_email');
    }
}
