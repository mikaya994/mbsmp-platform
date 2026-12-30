<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\ExpenseCategory;
use App\Models\FormSubmission;
use App\Models\IncomeTransaction;
use App\Models\Job;
use App\Models\JobInternalNote;
use App\Models\JobStatusHistory;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function token(User $user): string
    {
        return $user->createToken('phpunit')->plainTextToken;
    }

    /** @return array<string, string> */
    private function auth(User $user): array
    {
        // Sanctum caches the resolved user on the guard across test requests; reset it
        // so each request authenticates from the bearer token it sends, like real traffic.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $this->token($user), 'Accept' => 'application/json'];
    }

    private function makeService(Business $business, string $name): Service
    {
        $category = $this->makeCategory($business, $name . ' Category');

        return Service::create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'is_active' => true,
        ]);
    }

    /** Creates a submitted request (submission + job) owned by the business. */
    private function makeRequest(Business $business, string $reference, array $jobExtra = []): FormSubmission
    {
        $submission = FormSubmission::create([
            'business_id' => $business->id,
            'reference_no' => $reference,
            'status' => $jobExtra['status'] ?? 'pending_review',
            'customer_name' => 'Customer ' . $reference,
            'customer_phone' => '+255700' . random_int(100000, 999999),
            'form_title' => 'Service Form',
            'submitted_at' => now(),
        ]);

        $job = Job::create(array_merge([
            'business_id' => $business->id,
            'submission_id' => $submission->id,
            'title' => 'Job ' . $reference,
            'priority' => 'normal',
            'status' => $submission->status,
            'payment_status' => 'pending',
        ], $jobExtra));

        JobStatusHistory::create([
            'business_id' => $business->id,
            'job_id' => $job->id,
            'submission_id' => $submission->id,
            'from_status' => null,
            'to_status' => $submission->status,
            'note' => 'Request submitted',
            'changed_by' => null,
            'created_at' => now(),
        ]);

        return $submission->fresh();
    }

    public function test_login_returns_token_user_permissions_and_meta_and_rejects_bad_credentials()
    {
        [$business, $admin] = $this->makeBusiness('Api Login Biz');

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => $admin->email,
            'password' => 'Admin@12345',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $admin->id)
            ->assertJsonPath('user.role', User::ROLE_BUSINESS_ADMIN)
            ->assertJsonPath('user.business.id', $business->id)
            ->assertJsonPath('user.business.name', 'Api Login Biz')
            ->assertJsonPath('user.modules.finance', true)
            ->assertJsonStructure(['token', 'user' => ['permissions', 'modules'], 'meta' => ['statuses', 'payment_methods', 'locales']]);
        $this->assertIsString($response->json('token'));

        // Username also works for login.
        $this->postJson('/api/v1/auth/login', ['login' => $admin->username, 'password' => 'Admin@12345'])->assertOk();

        $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'wrong-password'])
            ->assertStatus(422)->assertJsonValidationErrors('login');

        // Inactive/blocked accounts cannot sign in through the API and get a clear account-status error.
        $admin->update(['status' => 'inactive']);
        $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'Admin@12345'])
            ->assertStatus(403)->assertJsonPath('code', 'account_inactive');
        $admin->update(['status' => 'blocked', 'block_reason' => 'Test block']);
        $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'Admin@12345'])
            ->assertStatus(403)->assertJsonPath('code', 'account_blocked');
    }

    public function test_api_requires_a_valid_token_and_logout_revokes_it()
    {
        [$business, $admin] = $this->makeBusiness('Api Token Biz');

        $this->getJson('/api/v1/dashboard')->assertStatus(401);
        $this->withToken('not-a-real-token')->getJson('/api/v1/me')->assertStatus(401);

        $headers = $this->auth($admin);
        $this->withHeaders($headers)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $admin->id);

        $this->withHeaders($headers)->postJson('/api/v1/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_business_admin_cannot_read_another_business_request_or_attachment_and_lists_stay_isolated()
    {
        Storage::fake('local');
        [$bizA, $adminA] = $this->makeBusiness('Tenant A Services');
        [$bizB, $adminB] = $this->makeBusiness('Tenant B Services');
        $reqA = $this->makeRequest($bizA, 'TNA-2026-00001');
        $reqB = $this->makeRequest($bizB, 'TNB-2026-00001');

        $listA = $this->withHeaders($this->auth($adminA))->getJson('/api/v1/requests')->assertOk();
        $refs = collect($listA->json('data'))->pluck('reference_no')->all();
        $this->assertContains('TNA-2026-00001', $refs);
        $this->assertNotContains('TNB-2026-00001', $refs);

        // Manipulated IDs return 404, never another tenant's record.
        $this->withHeaders($this->auth($adminA))->getJson('/api/v1/requests/' . $reqB->id)->assertStatus(404);
        $this->withHeaders($this->auth($adminA))->postJson('/api/v1/requests/' . $reqB->id . '/status', ['status' => 'accepted'])->assertStatus(404);
        $this->withHeaders($this->auth($adminA))->getJson('/api/v1/requests/' . $reqA->id . '/attachments/999')->assertStatus(404);

        // Business B's admin cannot touch Business A's request either.
        $this->withHeaders($this->auth($adminB))->getJson('/api/v1/requests/' . $reqA->id)->assertStatus(404);
        $this->withHeaders($this->auth($adminB))->getJson('/api/v1/requests/' . $reqB->id)->assertOk()->assertJsonPath('data.reference_no', 'TNB-2026-00001');
    }

    public function test_staff_with_limited_permissions_only_sees_assigned_jobs_and_is_blocked_from_finance()
    {
        [$business, $admin] = $this->makeBusiness('Staff Scope Biz');
        $staff = $this->makeStaff($business, ['jobs.view', 'jobs.process']);
        $mineJobOwner = $business->adminUsers()->first();
        $reqMine = $this->makeRequest($business, 'STF-2026-00001', ['assigned_to' => $staff->id, 'status' => 'in_progress']);
        $reqOther = $this->makeRequest($business, 'STF-2026-00002', ['assigned_to' => $mineJobOwner->id, 'status' => 'pending_review']);

        $headers = $this->auth($staff);

        $list = $this->withHeaders($headers)->getJson('/api/v1/requests')->assertOk();
        $refs = collect($list->json('data'))->pluck('reference_no')->all();
        $this->assertSame(['STF-2026-00001'], $refs);

        // Not assigned -> forbidden; assigned -> allowed.
        $this->withHeaders($headers)->getJson('/api/v1/requests/' . $reqOther->id)->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/v1/requests/' . $reqMine->id)->assertOk()
            ->assertJsonPath('data.can.process', true)
            ->assertJsonPath('data.can.assign', false);

        // No finance permission -> 403 and no finance data on the dashboard.
        $this->withHeaders($headers)->getJson('/api/v1/finance/summary')->assertStatus(403)->assertJsonPath('code', 'forbidden');
        $this->withHeaders($headers)->postJson('/api/v1/finance/income', ['service_id' => 1, 'amount' => 10, 'transaction_at' => now()->toDateTimeString(), 'payment_method' => 'cash'])->assertStatus(403);
        $dash = $this->withHeaders($headers)->getJson('/api/v1/dashboard')->assertOk();
        $this->assertNull($dash->json('data.finance'));
        $this->assertTrue($dash->json('data.staff_view'));
        $this->assertSame(1, $dash->json('data.stats.assigned'));

        // Assigned job status update works for jobs.process and records history.
        $this->withHeaders($headers)->postJson('/api/v1/jobs/' . $reqMine->job->id . '/status', ['status' => 'completed', 'note' => 'Done'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        // …while requests.process is still required for the request-level endpoint.
        $this->withHeaders($headers)->postJson('/api/v1/requests/' . $reqMine->id . '/status', ['status' => 'completed'])->assertStatus(403);
        $this->assertSame('completed', $reqMine->fresh()->status);
        $this->assertSame('completed', $reqMine->job->fresh()->status);

        // Staff without jobs.assign cannot assign.
        $this->withHeaders($headers)->postJson('/api/v1/requests/' . $reqMine->id . '/assign', ['assigned_to' => $staff->id])->assertStatus(403);
    }

    public function test_status_assignment_notes_and_notifications_flow_through_the_api()
    {
        [$business, $admin] = $this->makeBusiness('Flow Biz');
        $staff = $this->makeStaff($business, ['requests.view', 'requests.process', 'jobs.view', 'jobs.view_all']);
        $req = $this->makeRequest($business, 'FLW-2026-00001');
        $headers = $this->auth($admin);

        // Assign to staff -> under_review, assignment recorded, staff notified.
        $this->withHeaders($headers)->postJson('/api/v1/requests/' . $req->id . '/assign', ['assigned_to' => $staff->id, 'note' => 'Please handle'])
            ->assertOk()
            ->assertJsonPath('data.status', 'under_review')
            ->assertJsonPath('data.job.assigned_to', $staff->id)
            ->assertJsonPath('data.job.assignee_name', $staff->name);
        $this->assertSame(1, Notification::where('user_id', $staff->id)->where('type', 'job_assigned')->count());

        // Internal note is stored under the business.
        $this->withHeaders($headers)->postJson('/api/v1/requests/' . $req->id . '/notes', ['note' => 'Customer called'])
            ->assertOk()->assertJsonPath('data.notes.0.note', 'Customer called');
        $this->assertSame(1, JobInternalNote::where('job_id', $req->job->id)->count());

        // Status update records history with the actor.
        $updated = $this->withHeaders($headers)->postJson('/api/v1/requests/' . $req->id . '/status', ['status' => 'in_progress', 'note' => 'Started'])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $history = $updated->json('data.history');
        $last = end($history);
        $this->assertSame('in_progress', $last['to']);
        $this->assertSame($admin->name, $last['changed_by']);
        $this->assertSame('Started', $last['note']);

        // Invalid status rejected.
        $this->withHeaders($headers)->postJson('/api/v1/requests/' . $req->id . '/status', ['status' => 'nonsense'])
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_assignment_rejects_staff_from_another_business_and_cross_tenant_income_is_rejected()
    {
        [$bizA, $adminA] = $this->makeBusiness('Assign A');
        [$bizB, $adminB] = $this->makeBusiness('Assign B');
        $staffB = $this->makeStaff($bizB, ['jobs.view']);
        $reqA = $this->makeRequest($bizA, 'ASN-2026-00001');
        $serviceB = $this->makeService($bizB, 'Foreign Service');

        $this->withHeaders($this->auth($adminA))
            ->postJson('/api/v1/requests/' . $reqA->id . '/assign', ['assigned_to' => $staffB->id])
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to');

        $this->withHeaders($this->auth($adminA))
            ->postJson('/api/v1/finance/income', [
                'service_id' => $serviceB->id,
                'amount' => 50,
                'transaction_at' => now()->toDateTimeString(),
                'payment_method' => 'cash',
            ])
            ->assertStatus(422)->assertJsonValidationErrors('service_id');
    }

    public function test_income_and_expense_can_be_recorded_from_the_api_and_summary_totals_match()
    {
        [$business, $admin] = $this->makeBusiness('Finance Api Biz');
        $service = $this->makeService($business, 'Printing');
        $category = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'Transport', 'is_active' => true]);
        $headers = $this->auth($admin);

        $income = $this->withHeaders($headers)->postJson('/api/v1/finance/income', [
            'service_id' => $service->id,
            'amount' => 120.5,
            'transaction_at' => now()->toDateTimeString(),
            'payment_method' => 'mobile_money',
            'reference' => 'MOMO-1',
            'description' => 'Two copies',
        ])->assertStatus(201)->assertJsonPath('data.service_name', 'Printing');
        $this->assertSame($admin->id, (int) IncomeTransaction::find($income->json('data.id'))->recorded_by);

        $expense = $this->withHeaders($headers)->postJson('/api/v1/finance/expenses', [
            'title' => 'Boda fare',
            'expense_category_id' => $category->id,
            'amount' => 20.5,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ])->assertStatus(201)->assertJsonPath('data.title', 'Boda fare');

        $summary = $this->withHeaders($headers)->getJson('/api/v1/finance/summary')->assertOk();
        $this->assertEqualsWithDelta(120.5, $summary->json('data.ranges.today.income'), 0.001);
        $this->assertEqualsWithDelta(20.5, $summary->json('data.ranges.today.expenses'), 0.001);
        $this->assertEqualsWithDelta(100.0, $summary->json('data.ranges.today.profit'), 0.001);
        $this->assertEqualsWithDelta(100.0, $summary->json('data.cashbook.net'), 0.001);
        $this->assertEqualsWithDelta(100.0, $summary->json('data.cashbook.closing'), 0.001);

        $list = $this->withHeaders($headers)->getJson('/api/v1/finance/income')->assertOk();
        $this->assertEqualsWithDelta(120.5, $list->json('meta.period_total'), 0.001);
        $this->assertSame('Printing', $list->json('data.0.service_name'));

        $expenses = $this->withHeaders($headers)->getJson('/api/v1/finance/expenses')->assertOk();
        $this->assertSame('Boda fare', $expenses->json('data.0.title'));

        // Lookups only expose the caller's own services and categories.
        $lookups = $this->withHeaders($headers)->getJson('/api/v1/lookups')->assertOk();
        $this->assertSame(['Printing'], collect($lookups->json('data.services'))->pluck('name')->all());
    }

    public function test_completed_work_can_be_uploaded_through_the_job_endpoint_with_tenant_scope()
    {
        Storage::fake('local');
        [$business, $admin] = $this->makeBusiness('Upload Api Biz');
        $req = $this->makeRequest($business, 'UPL-2026-00001');

        $this->withHeaders($this->auth($admin))
            ->post('/api/v1/jobs/' . $req->job->id . '/upload', [
                'files' => [UploadedFile::fake()->create('certificate.pdf', 120, 'application/pdf')],
                'note' => 'Final copy',
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.attachments.0.type', 'completed_work');

        $fresh = $req->fresh();
        $this->assertSame('completed', $fresh->job->fresh()->status);
        $this->assertCount(1, $fresh->attachments);

        // A disallowed executable upload is rejected.
        $this->withHeaders($this->auth($admin))
            ->post('/api/v1/jobs/' . $req->job->id . '/upload', [
                'files' => [UploadedFile::fake()->create('payload.exe', 10, 'application/octet-stream')],
            ], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_suspended_or_expired_business_is_blocked_on_business_endpoints_but_can_still_sign_in()
    {
        [$business, $admin] = $this->makeBusiness('Blocked Api Biz', ['status' => 'suspended']);

        $login = $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'Admin@12345'])->assertOk();
        $this->assertSame('suspended', $login->json('user.business.status'));

        $headers = ['Authorization' => 'Bearer ' . $login->json('token'), 'Accept' => 'application/json'];
        $this->withHeaders($headers)->getJson('/api/v1/dashboard')
            ->assertStatus(403)->assertJsonPath('code', 'business_suspended');
        $this->withHeaders($headers)->getJson('/api/v1/requests')->assertStatus(403);

        // Expired subscription (date in the past) is also blocked as expired.
        $business->update(['status' => 'active', 'subscription_expires_at' => now()->subDay()->toDateString()]);
        $this->withHeaders($headers)->getJson('/api/v1/dashboard')
            ->assertStatus(403)->assertJsonPath('code', 'business_expired');
    }

    public function test_super_admin_api_lists_businesses_extends_and_suspends_them_while_business_admin_is_forbidden()
    {
        [$bizA, $adminA] = $this->makeBusiness('SA Target Biz');
        $super = $this->makeSuperAdmin();

        $this->withHeaders($this->auth($adminA))->getJson('/api/v1/super-admin/businesses')->assertStatus(403);
        $this->withHeaders($this->auth($adminA))->getJson('/api/v1/super-admin/businesses/' . $bizA->id)->assertStatus(403);

        $superHeaders = $this->auth($super);
        $dash = $this->withHeaders($superHeaders)->getJson('/api/v1/super-admin/dashboard')->assertOk();
        $this->assertSame('super_admin', $dash->json('data.role'));
        $this->assertGreaterThanOrEqual(1, $dash->json('data.stats.businesses_total'));

        $list = $this->withHeaders($superHeaders)->getJson('/api/v1/super-admin/businesses?q=SA%20Target')->assertOk();
        $this->assertSame(['SA Target Biz'], collect($list->json('data'))->pluck('name')->all());

        $before = $bizA->fresh()->subscription_expires_at->copy();
        $extend = $this->withHeaders($superHeaders)->postJson('/api/v1/super-admin/businesses/' . $bizA->id . '/extend', ['days' => 30])
            ->assertOk();
        $this->assertTrue($bizA->fresh()->subscription_expires_at->equalTo($before->addDays(30)));
        $this->assertSame('active', $extend->json('data.status'));

        $this->withHeaders($superHeaders)->postJson('/api/v1/super-admin/businesses/' . $bizA->id . '/suspend', ['note' => 'Non payment'])
            ->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->withHeaders($superHeaders)->postJson('/api/v1/super-admin/businesses/' . $bizA->id . '/activate')
            ->assertOk()->assertJsonPath('data.status', 'active');

        $this->withHeaders($superHeaders)->getJson('/api/v1/super-admin/businesses/999999')->assertStatus(404);
    }

    public function test_notifications_are_private_to_their_owner_and_can_be_marked_read()
    {
        [$business, $admin] = $this->makeBusiness('Notify Biz');
        $staff = $this->makeStaff($business, ['requests.view']);

        $mine = Notification::create(['business_id' => $business->id, 'user_id' => $admin->id, 'type' => 'new_request', 'title' => 'New request', 'message' => 'A new request arrived']);
        $theirs = Notification::create(['business_id' => $business->id, 'user_id' => $staff->id, 'type' => 'new_request', 'title' => 'Staff alert', 'message' => 'Assigned to you']);

        $list = $this->withHeaders($this->auth($admin))->getJson('/api/v1/notifications')->assertOk();
        $this->assertSame(1, $list->json('meta.total'));
        $this->assertSame(1, $list->json('meta.unread'));
        $this->assertSame('New request', $list->json('data.0.title'));

        // Another user's notification cannot be marked read via ID manipulation.
        $this->withHeaders($this->auth($admin))->postJson('/api/v1/notifications/' . $theirs->id . '/read')->assertStatus(404);
        $this->assertNull($theirs->fresh()->read_at);

        $this->withHeaders($this->auth($admin))->postJson('/api/v1/notifications/' . $mine->id . '/read')->assertOk();
        $this->assertNotNull($mine->fresh()->read_at);

        Notification::create(['business_id' => $business->id, 'user_id' => $admin->id, 'type' => 'payment', 'title' => 'Paid', 'message' => 'Payment confirmed']);
        $this->withHeaders($this->auth($admin))->getJson('/api/v1/notifications/unread')->assertOk()->assertJsonPath('data.unread', 1);
        $this->withHeaders($this->auth($admin))->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->withHeaders($this->auth($admin))->getJson('/api/v1/notifications/unread')->assertOk()->assertJsonPath('data.unread', 0);
    }

    public function test_locale_password_change_and_swahili_validation_messages_work_through_the_api()
    {
        [$business, $admin] = $this->makeBusiness('Locale Api Biz');
        $headers = $this->auth($admin);

        $this->withHeaders($headers)->putJson('/api/v1/me/locale', ['locale' => 'sw'])
            ->assertOk()->assertJsonPath('locale', 'sw')->assertJsonPath('data.locale', 'sw');
        $this->assertSame('sw', $admin->fresh()->locale);

        // Swahili validation messages are returned when the client asks for sw.
        $sw = $this->withHeaders($headers + ['X-Locale' => 'sw'])
            ->postJson('/api/v1/finance/expenses', ['title' => '', 'amount' => 5, 'expense_date' => now()->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors('title');
        $this->assertNotSame('The title field is required.', $sw->json('errors.title.0'));

        $this->withHeaders($headers)->putJson('/api/v1/me/locale', ['locale' => 'xx'])->assertStatus(422);

        // Password change validates the current password and revokes old tokens.
        $this->withHeaders($headers)->putJson('/api/v1/me/password', [
            'current_password' => 'not-my-password', 'password' => 'NewPass@12345', 'password_confirmation' => 'NewPass@12345',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->withHeaders($headers)->putJson('/api/v1/me/password', [
            'current_password' => 'Admin@12345', 'password' => 'NewPass@12345', 'password_confirmation' => 'NewPass@12345',
        ])->assertOk();
        $this->assertTrue(Hash::check('NewPass@12345', $admin->fresh()->password));

        $this->postJson('/api/v1/auth/login', ['login' => $admin->email, 'password' => 'NewPass@12345'])->assertOk();
    }

    public function test_shared_hosting_cron_fallback_runs_the_scheduler_only_with_the_configured_token()
    {
        // No token configured -> the endpoint does not exist.
        config(['app.cron_token' => '']);
        $this->get('/cron/run?token=anything')->assertStatus(404);

        config(['app.cron_token' => 'cron-secret-123']);
        $this->get('/cron/run')->assertStatus(403);
        $this->get('/cron/run?token=wrong-token')->assertStatus(403);

        $this->get('/cron/run?token=cron-secret-123')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('command', 'subscriptions:check');
    }
}
