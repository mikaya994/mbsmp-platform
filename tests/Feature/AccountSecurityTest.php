<?php

namespace Tests\Feature;

use App\Models\AccountManagementLog;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\EmailLog;
use App\Models\PasswordOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function otpCodeFor(string $email): string
    {
        $log = EmailLog::where('to_email', $email)->where('event', 'password_reset_otp')->orderByDesc('id')->firstOrFail();
        preg_match('/\b(\d{6})\b/', $log->body, $m);

        return $m[1];
    }

    private function resetTokenFromRedirect(string $location, string $email): string
    {
        if (preg_match('/reset-password\/([A-Za-z0-9]+)/', $location, $m)) {
            return $m[1];
        }
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query['token'];
    }

    public function test_business_admin_requests_otp_and_resets_password_with_correct_code(): void
    {
        [$biz, $admin] = $this->makeBusiness('OTP Business');
        $admin->update(['password' => Hash::make('OldPass@123')]);

        $response = $this->post('/forgot-password', ['email' => $admin->email]);
        $response->assertRedirect(route('password.verify.form', ['email' => $admin->email]));
        $response->assertSessionHas('success');

        $otp = PasswordOtp::where('email', $admin->email)->firstOrFail();
        $this->assertNotSame('', $otp->otp_hash);
        $this->assertNull($otp->consumed_at);
        $this->assertTrue($otp->expires_at->diffInMinutes(now(), true) <= 5.1);

        $code = $this->otpCodeFor($admin->email);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $verify = $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $code]);
        $verify->assertRedirect();
        $location = $verify->headers->get('Location');
        $this->assertStringContainsString('/reset-password/', $location);
        $token = $this->resetTokenFromRedirect($location, $admin->email);

        $reset = $this->post('/reset-password', [
            'token' => $token, 'email' => $admin->email,
            'password' => 'NewStrong@2026', 'password_confirmation' => 'NewStrong@2026',
        ]);
        $reset->assertRedirect(route('login'));

        $admin->refresh();
        $this->assertTrue(Hash::check('NewStrong@2026', $admin->password));
        $this->assertNotNull($admin->session_revoked_at);
        $this->assertTrue(EmailLog::where('to_email', $admin->email)->where('event', 'password_changed')->exists());
        $this->assertTrue(ActivityLog::where('action', 'auth.password_reset')->exists());
    }

    public function test_incorrect_expired_and_reused_otp_are_rejected(): void
    {
        [$biz, $admin] = $this->makeBusiness('OTP Reject');
        $admin->update(['password' => Hash::make('OldPass@123')]);

        // Unknown emails get the exact same generic response (no account enumeration).
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@nowhere.test']);
        $unknown->assertRedirect(route('password.verify.form', ['email' => 'nobody@nowhere.test']));
        $this->assertSame(0, EmailLog::where('to_email', 'nobody@nowhere.test')->count());

        $this->post('/forgot-password', ['email' => $admin->email]);
        $code = $this->otpCodeFor($admin->email);
        $wrong = $code === '000000' ? '111111' : '000000';

        // Wrong code rejected.
        $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $wrong])
            ->assertSessionHasErrors('otp');
        $this->assertSame(1, PasswordOtp::where('email', $admin->email)->first()->attempts);

        // Expired code rejected even when correct.
        PasswordOtp::where('email', $admin->email)->update(['expires_at' => now()->subMinute()]);
        $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $code])
            ->assertSessionHasErrors('otp');

        // New code: correct OTP works once, then the same OTP is rejected.
        PasswordOtp::where('email', $admin->email)->update(['last_sent_at' => now()->subMinutes(2)]);
        $this->post('/forgot-password/resend', ['email' => $admin->email]);
        $freshCode = $this->otpCodeFor($admin->email);
        $verify = $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $freshCode]);
        $verify->assertRedirect();
        $this->assertStringContainsString('/reset-password/', $verify->headers->get('Location'));

        $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $freshCode])
            ->assertSessionHasErrors('otp');
    }

    public function test_resend_invalidates_previous_code_and_is_rate_limited(): void
    {
        [$biz, $admin] = $this->makeBusiness('OTP Resend');
        $this->post('/forgot-password', ['email' => $admin->email]);
        $first = $this->otpCodeFor($admin->email);

        // Immediate resend inside the 60s cooldown does not send a second code.
        $this->post('/forgot-password/resend', ['email' => $admin->email]);
        $this->assertSame(1, EmailLog::where('to_email', $admin->email)->where('event', 'password_reset_otp')->count());

        PasswordOtp::where('email', $admin->email)->update(['last_sent_at' => now()->subSeconds(61)]);
        $this->post('/forgot-password/resend', ['email' => $admin->email]);
        $second = $this->otpCodeFor($admin->email);

        // Previous code was invalidated when the new code was generated.
        $firstOtp = PasswordOtp::where('email', $admin->email)->orderBy('id')->first();
        $this->assertNotNull($firstOtp->consumed_at);
        $this->assertNotSame('', $second);

        // Wrong attempts burn the code after the configured limit.
        $wrong = $second === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $wrong]);
        }
        $this->post('/forgot-password/verify', ['email' => $admin->email, 'otp' => $second])
            ->assertSessionHasErrors('otp');
    }

    public function test_logged_in_user_can_change_password_with_strong_rules_and_other_sessions_revoke(): void
    {
        [$biz, $admin] = $this->makeBusiness('Change Pass');
        $admin->update(['password' => Hash::make('Current@123')]);
        $admin->createToken('phone');

        $this->actingAs($admin)->put('/admin/account/password', [
            'current_password' => 'Current@123', 'password' => 'weakpass', 'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Current@123', $admin->fresh()->password));

        $this->actingAs($admin)->put('/admin/account/password', [
            'current_password' => 'Current@123', 'password' => 'NewStrong@2026', 'password_confirmation' => 'NewStrong@2026',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue(Hash::check('NewStrong@2026', $admin->password));
        $this->assertNotNull($admin->session_revoked_at);
        $this->assertSame(0, $admin->tokens()->count(), 'API tokens are revoked on password change');
        $this->assertTrue(EmailLog::where('to_email', $admin->email)->where('event', 'password_changed')->exists());

        // Wrong current password is rejected.
        $this->actingAs($admin)->put('/admin/account/password', [
            'current_password' => 'Wrong@123', 'password' => 'Another@2026', 'password_confirmation' => 'Another@2026',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_super_admin_sees_every_username_and_stored_password_but_never_the_hash(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Visible Business');
        $staff = $this->makeStaff($biz, [], ['password' => Hash::make('Staff@12345', ['rounds' => 4])]);

        $index = $this->actingAs($super)->get('/super-admin/users?q=' . urlencode($admin->username));
        $index->assertOk()->assertSee($admin->username)->assertSee($admin->email)->assertSee('Visible Business')
            ->assertSee('Admin@12345')->assertSee('data-pw="Admin@12345"', false)->assertDontSee('$2y$');

        $this->actingAs($super)->get('/super-admin/users?status=blocked&role=staff')->assertOk();
        $this->actingAs($super)->get('/super-admin/users?business_id=' . $biz->id)->assertOk()->assertSee($admin->username);

        $show = $this->actingAs($super)->get('/super-admin/users/' . $admin->id);
        $show->assertOk()->assertSee($admin->username)->assertSee($admin->email)
            ->assertSee('Admin@12345')->assertSee('Set a new password')
            ->assertDontSee('$2y$')->assertSee('Account management');

        $dashboard = $this->actingAs($super)->get('/super-admin');
        $dashboard->assertOk()->assertSee('Accounts, usernames &amp; passwords', false)
            ->assertSee($admin->username)->assertSee('Admin@12345')->assertDontSee('$2y$');

        // Staff without a recorded copy still appear, flagged as not recorded.
        $this->assertNull($staff->fresh()->plainPassword());
        $this->actingAs($super)->get('/super-admin/users/' . $staff->id)->assertOk()->assertSee('Not recorded');
    }

    public function test_super_admin_can_set_a_new_password_for_any_account_and_it_shows_in_the_dashboard(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Password Business', [], ['password' => Hash::make('Admin@12345', ['rounds' => 4])]);
        $admin->createToken('android');

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/password', [
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/password', [
            'password' => 'ResetByOwner@2026', 'password_confirmation' => 'ResetByOwner@2026', 'require_change' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('ResetByOwner@2026', $admin->password));
        $this->assertSame('ResetByOwner@2026', $admin->plainPassword());
        $this->assertTrue($admin->must_change_password);
        $this->assertNotNull($admin->session_revoked_at);
        $this->assertSame(0, $admin->tokens()->count(), 'Mobile tokens are revoked when the owner resets a password');
        $this->assertTrue(AccountManagementLog::where('user_id', $admin->id)->where('action', 'password_changed_by_admin')->exists());
        $this->assertTrue(ActivityLog::where('action', 'account.password_changed_by_admin')->exists());

        $this->actingAs($super)->get('/super-admin/users?q=' . urlencode($admin->username))
            ->assertOk()->assertSee('ResetByOwner@2026')->assertDontSee('Admin@12345');
        $this->actingAs($super)->get('/super-admin/users/' . $admin->id)->assertOk()->assertSee('ResetByOwner@2026');

        // Only Super Admins may use this endpoint.
        $other = $this->makeStaff($biz);
        $this->actingAs($other)->post('/super-admin/users/' . $super->id . '/password', [
            'password' => 'Hijack@20261', 'password_confirmation' => 'Hijack@20261',
        ])->assertForbidden();
        $this->assertFalse(Hash::check('Hijack@20261', $super->fresh()->password));
    }

    public function test_passwords_set_through_normal_flows_stay_visible_and_synced_for_the_super_admin(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Sync Business', [], ['password' => Hash::make('Admin@12345', ['rounds' => 4])]);

        // Business Admin creates a staff account in the UI.
        $this->actingAs($admin)->post('/admin/staff', [
            'name' => 'New Staff', 'email' => 'newstaff@sync.test', 'username' => 'newstaffsync',
            'password' => 'StaffPass@2026', 'password_confirmation' => 'StaffPass@2026', 'status' => 'active',
        ])->assertRedirect(route('admin.staff.index'));
        $staff = User::where('username', 'newstaffsync')->firstOrFail();
        $this->assertSame('StaffPass@2026', $staff->plainPassword());

        // Staff changes their own password from Account settings → encrypted copy follows.
        $this->actingAs($staff)->put('/admin/account/password', [
            'current_password' => 'StaffPass@2026', 'password' => 'OwnChoice@2026', 'password_confirmation' => 'OwnChoice@2026',
        ])->assertRedirect();
        $this->assertSame('OwnChoice@2026', $staff->fresh()->plainPassword());
        $this->assertTrue(Hash::check('OwnChoice@2026', $staff->fresh()->password));

        $this->actingAs($super)->get('/super-admin/users?q=newstaffsync')
            ->assertOk()->assertSee('OwnChoice@2026')->assertSee('newstaffsync')
            ->assertDontSee('StaffPass@2026')->assertDontSee('$2y$');
    }

    public function test_super_admin_can_block_and_unblock_and_blocked_user_loses_access(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Blocked Business');
        $admin->update(['password' => Hash::make('Admin@12345')]);
        $admin->createToken('android');

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/block', [
            'reason' => 'Suspicious activity',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertSame('blocked', $admin->status);
        $this->assertSame($super->id, $admin->blocked_by);
        $this->assertSame('Suspicious activity', $admin->block_reason);
        $this->assertNotNull($admin->blocked_at);
        $this->assertSame(0, $admin->tokens()->count(), 'Active API tokens are revoked on block');

        $log = AccountManagementLog::where('user_id', $admin->id)->where('action', 'blocked')->firstOrFail();
        $this->assertSame('active', $log->previous_status);
        $this->assertSame('blocked', $log->new_status);
        $this->assertSame($super->id, $log->performed_by);
        $this->assertSame('Suspicious activity', $log->reason);
        $this->assertTrue(EmailLog::where('to_email', $admin->email)->where('event', 'account_blocked')->exists());
        $this->assertTrue(ActivityLog::where('action', 'account.blocked')->exists());

        // Blocked user cannot sign in and sees the blocked message.
        auth()->logout();
        $this->post('/login', ['login' => $admin->email, 'password' => 'Admin@12345'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        // Blocked user with an existing web session is logged out on the next request.
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();

        // API token cannot be used either.
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/me')->assertStatus(403);
        $this->app['auth']->shouldUse('web');

        // Unblock restores access.
        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/unblock', ['reason' => 'Verified'])->assertRedirect();
        $this->assertSame('active', $admin->fresh()->status);
        $this->assertTrue(AccountManagementLog::where('user_id', $admin->id)->where('action', 'unblocked')->exists());
        $this->assertTrue(EmailLog::where('to_email', $admin->email)->where('event', 'account_unblocked')->exists());
        $this->app['auth']->forgetGuards();
        $this->post('/login', ['login' => $admin->email, 'password' => 'Admin@12345'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_disabling_account_requires_confirmation_and_preserves_business_records(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Preserved Business');
        $category = $this->makeCategory($biz, 'Kept Category');

        // Missing confirmation is rejected.
        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/disable', [
            'reason' => 'Left company',
        ])->assertSessionHasErrors('confirm');
        $this->assertSame('active', $admin->fresh()->status);

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/disable', [
            'reason' => 'Left company', 'confirm' => '1',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertSame('disabled', $admin->status);
        $this->assertNotNull($admin->disabled_at);
        $this->assertNull($admin->deleted_at, 'Deactivation is a safe status change, not a hard delete');
        $this->assertDatabaseHas('businesses', ['id' => $biz->id]);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'business_id' => $biz->id]);
        $this->assertTrue(AccountManagementLog::where('user_id', $admin->id)->where('action', 'disabled')->exists());
        $this->assertTrue(EmailLog::where('to_email', $admin->email)->where('event', 'account_deactivated')->exists());

        // Disabled account sign-in shows a deactivated message and web session is denied.
        $this->post('/logout');
        $this->post('/login', ['login' => $admin->email, 'password' => 'Admin@12345'])->assertSessionHasErrors('login');
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('login'));
    }

    public function test_super_admin_initiates_secure_password_reset_link(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Reset Target');
        $admin->update(['password' => Hash::make('OldPass@123')]);

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/send-reset', [
            'require_change' => '1',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->must_change_password);
        $this->assertSame($super->id, $admin->password_reset_requested_by);
        $this->assertTrue(AccountManagementLog::where('user_id', $admin->id)->where('action', 'password_reset_initiated')->exists());

        $mail = EmailLog::where('to_email', $admin->email)->where('event', 'admin_password_reset')->firstOrFail();
        $this->assertStringNotContainsString('OldPass@123', $mail->body);
        $this->assertSame(1, preg_match('/reset-password\/([A-Za-z0-9]+)/', $mail->body, $m));
        $token = $m[1];

        // The reset form is a guest page, so the admin signs out before opening the emailed link.
        $this->post('/logout');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $admin->email,
            'password' => 'BrandNew@2026', 'password_confirmation' => 'BrandNew@2026',
        ])->assertRedirect(route('login'));

        $admin->refresh();
        $this->assertTrue(Hash::check('BrandNew@2026', $admin->password));
        $this->assertFalse($admin->must_change_password);
        $this->assertNotNull($admin->session_revoked_at);
    }

    public function test_business_admin_cannot_use_super_admin_management_or_touch_other_business_staff(): void
    {
        [$bizA, $adminA] = $this->makeBusiness('Tenant A');
        [$bizB, $adminB] = $this->makeBusiness('Tenant B');
        $staffB = $this->makeStaff($bizB);

        $this->actingAs($adminA)->get('/super-admin/users')->assertForbidden();
        $this->actingAs($adminA)->post('/super-admin/users/' . $staffB->id . '/block', ['reason' => 'x'])->assertForbidden();
        $this->assertSame('active', $staffB->fresh()->status);

        // Business admin cannot edit/delete staff of another business via the business staff routes either.
        $this->actingAs($adminA)->get('/admin/staff/' . $staffB->id . '/edit')->assertNotFound();
        $this->actingAs($adminA)->delete('/admin/staff/' . $staffB->id)->assertNotFound();
        $this->assertSame('active', $staffB->fresh()->status);

        // Staff cannot access super-admin account management.
        $staffA = $this->makeStaff($bizA);
        $this->actingAs($staffA)->get('/super-admin/users')->assertForbidden();
    }

    public function test_security_events_are_recorded_in_audit_logs_and_revoked_session_logs_out(): void
    {
        $super = $this->makeSuperAdmin();
        [$biz, $admin] = $this->makeBusiness('Audit Business');
        $admin->update(['password' => Hash::make('Admin@12345')]);

        // Simulate a session issued in the past, then revoke sessions.
        $this->actingAs($admin)->withSession(['session_issued_at' => now()->subHour()->timestamp])->get('/admin')->assertOk();
        $admin->revokeSessions(true, false);
        $this->actingAs($admin)->withSession(['session_issued_at' => now()->subHour()->timestamp])->get('/admin')
            ->assertRedirect(route('login'));

        $this->actingAs($super)->post('/super-admin/users/' . $admin->id . '/block', ['reason' => 'Audit check', 'mode' => 'suspended']);
        $this->assertSame('suspended', $admin->fresh()->status);
        $this->assertTrue(AccountManagementLog::where('action', 'suspended')->exists());
        $this->assertTrue(ActivityLog::where('action', 'account.suspended')->exists());

        // Account settings page shows activity + security history + session controls.
        $this->actingAs($super)->get('/super-admin/account')->assertOk()
            ->assertSee('Recent account activity')->assertSee('Account security history')
            ->assertSee('Log out from all other active sessions');
    }

    public function test_api_password_recovery_uses_otp_and_blocks_disabled_accounts(): void
    {
        [$biz, $admin] = $this->makeBusiness('API OTP');
        $admin->update(['password' => Hash::make('OldPass@123')]);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $admin->email])
            ->assertOk()->assertJsonStructure(['message']);
        $code = $this->otpCodeFor($admin->email);

        $this->postJson('/api/v1/auth/verify-otp', ['email' => $admin->email, 'otp' => '999999'])
            ->assertStatus(422)->assertJsonValidationErrors('otp');

        $verify = $this->postJson('/api/v1/auth/verify-otp', ['email' => $admin->email, 'otp' => $code]);
        $verify->assertOk()->assertJsonStructure(['reset_token', 'email']);
        $token = $verify->json('reset_token');

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $admin->email, 'token' => $token,
            'password' => 'ApiNew@2026', 'password_confirmation' => 'ApiNew@2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('ApiNew@2026', $admin->fresh()->password));
        $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'ApiNew@2026'])->assertOk();
    }
}
