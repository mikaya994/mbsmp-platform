<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\FormSubmission;
use App\Models\JobInternalNote;
use App\Models\JobStatusHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class StaffAndRoleTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function jobFor($business, $form, string $phone): FormSubmission
    {
        return \App\Services\FormEngine::submit($form, $business, \Illuminate\Http\Request::create('/x', 'POST', [
            'customer' => ['name' => 'Customer ' . $phone, 'phone' => $phone],
            'fields' => ['request_type' => 'New'],
        ]));
    }

    public function test_business_admin_can_create_role_with_permissions_and_assign_staff()
    {
        [$business, $admin] = $this->makeBusiness('Role Co');
        $this->ensurePermissions();
        $this->actingAs($admin);

        $this->post('/admin/roles', [
            'name' => 'Technician',
            'description' => 'Handles jobs',
            'permissions' => ['jobs.view', 'jobs.process', 'files.upload'],
        ])->assertRedirect(route('admin.roles.index'));
        $role = Role::withoutGlobalScopes()->where('business_id', $business->id)->where('slug', 'technician')->firstOrFail();
        $this->assertSame(3, $role->permissions()->count());

        $this->post('/admin/staff', [
            'name' => 'Technician One', 'email' => 'tech1@roleco.test', 'username' => 'tech1', 'phone' => '+255700111222',
            'password' => 'Staff@12345', 'password_confirmation' => 'Staff@12345', 'status' => 'active',
            'role_ids' => [$role->id],
        ])->assertRedirect(route('admin.staff.index'));

        $staff = User::where('email', 'tech1@roleco.test')->firstOrFail();
        $this->assertSame(User::ROLE_STAFF, $staff->role);
        $this->assertSame($business->id, $staff->business_id);
        $this->assertTrue($staff->hasPermission('jobs.view'));
        $this->assertFalse($staff->hasPermission('payments.confirm'));

        // Role in use cannot be deleted.
        $this->delete('/admin/roles/' . $role->id)->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);

        // Built-in role cannot be deleted.
        $systemRole = Role::withoutGlobalScopes()->where('business_id', $business->id)->where('is_system', true)->firstOrFail();
        $this->delete('/admin/roles/' . $systemRole->id)->assertSessionHasErrors('role');

        // Staff creation validates password confirmation and unique username.
        $this->post('/admin/staff', [
            'name' => 'Bad', 'email' => 'tech1@roleco.test', 'username' => 'tech1', 'password' => 'short', 'password_confirmation' => 'nope',
        ])->assertSessionHasErrors(['email', 'username', 'password']);
    }

    public function test_staff_only_sees_and_processes_assigned_jobs()
    {
        [$business, $admin] = $this->makeBusiness('Job Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);
        $own = $this->jobFor($business, $form, '+255701000111');
        $other = $this->jobFor($business, $form, '+255701000222');
        $staff = $this->makeStaff($business, ['jobs.view', 'jobs.process', 'files.upload', 'requests.view']);
        $otherStaff = $this->makeStaff($business, ['jobs.view']);
        $own->job->update(['assigned_to' => $staff->id, 'price' => 5000]);
        $other->job->update(['assigned_to' => $otherStaff->id]);

        $this->actingAs($staff);
        $this->get('/admin/jobs')->assertOk()->assertSee($own->reference_no)->assertDontSee($other->reference_no);
        $this->get('/admin/jobs/' . $own->job->id)->assertOk()->assertSee($own->reference_no);
        $this->get('/admin/jobs/' . $other->job->id)->assertForbidden();

        // Update status on own job.
        $this->post('/admin/jobs/' . $own->job->id . '/status', ['status' => 'in_progress', 'note' => 'Started working'])->assertRedirect();
        $this->assertSame('in_progress', $own->job->fresh()->status);
        $this->assertSame('in_progress', $own->fresh()->status);
        $this->assertTrue(JobStatusHistory::where('job_id', $own->job->id)->where('to_status', 'in_progress')->where('changed_by', $staff->id)->exists());

        // Cannot update someone else's job.
        $this->post('/admin/jobs/' . $other->job->id . '/status', ['status' => 'in_progress'])->assertForbidden();
        $this->post('/admin/jobs/' . $other->job->id . '/notes', ['note' => 'Nope'])->assertForbidden();
        $this->assertSame('pending_review', $other->job->fresh()->status);

        // Internal notes.
        $this->post('/admin/jobs/' . $own->job->id . '/notes', ['note' => 'Customer called to confirm'])->assertRedirect();
        $this->assertTrue(JobInternalNote::where('job_id', $own->job->id)->where('user_id', $staff->id)->exists());

        // Upload completed work -> job becomes completed, file is customer visible.
        Storage::fake('local');
        $this->post('/admin/jobs/' . $own->job->id . '/upload', [
            'files' => [UploadedFile::fake()->create('finished.pdf', 80, 'application/pdf')],
            'note' => 'All done',
        ])->assertRedirect();
        $this->assertSame('completed', $own->job->fresh()->status);
        $attachment = Attachment::withoutGlobalScopes()->where('job_id', $own->job->id)->where('type', 'completed_work')->firstOrFail();
        $this->assertTrue($attachment->customer_visible);
        $this->assertSame($staff->id, $attachment->uploaded_by);
        Storage::disk('local')->assertExists($attachment->path);

        // Staff with jobs.view but not jobs.view_all cannot see all jobs; a supervisor can.
        $this->get('/admin/jobs?assigned_to=' . $otherStaff->id)->assertOk()->assertDontSee($other->reference_no);
        $supervisor = $this->makeStaff($business, ['jobs.view', 'jobs.view_all']);
        $this->actingAs($supervisor)->get('/admin/jobs')->assertOk()->assertSee($own->reference_no)->assertSee($other->reference_no);
    }

    public function test_delivery_authorization_and_mark_delivered()
    {
        [$business, $admin] = $this->makeBusiness('Deliver Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);
        $sub = $this->jobFor($business, $form, '+255702000333');
        $job = $sub->job;
        \App\Services\PaymentService::changeStatus($job, 'completed', $admin, 'Done');

        $this->actingAs($admin)->post('/admin/jobs/' . $job->id . '/authorize-delivery', ['delivery_message' => 'Come collect it'])->assertRedirect();
        $job->refresh();
        $this->assertTrue($job->delivery_authorized);
        $this->assertSame('ready_for_delivery', $job->status);
        $this->assertSame('ready_for_delivery', $sub->fresh()->status);
        $this->assertSame('Come collect it', $job->delivery_message);

        $this->post('/admin/jobs/' . $job->id . '/delivered')->assertRedirect();
        $this->assertSame('delivered', $job->fresh()->status);
        $this->assertNotNull($job->fresh()->delivered_at);
    }

    public function test_staff_with_active_jobs_cannot_be_deleted_and_assignment_flow_works()
    {
        [$business, $admin] = $this->makeBusiness('Assign Co');
        $form = $this->makeForm($business, $this->basicSchema(), true);
        $sub = $this->jobFor($business, $form, '+255703000444');
        $staff = $this->makeStaff($business, ['jobs.view', 'jobs.process', 'jobs.view_all']);
        $this->actingAs($admin);

        $this->post('/admin/submissions/' . $sub->id . '/assign', ['assigned_to' => $staff->id, 'note' => 'Please handle'])->assertRedirect();
        $job = $sub->job->fresh();
        $this->assertSame($staff->id, $job->assigned_to);
        $this->assertSame('under_review', $job->status);
        $this->assertSame('under_review', $sub->fresh()->status);
        $this->assertDatabaseHas('job_assignments', ['job_id' => $job->id, 'user_id' => $staff->id, 'assigned_by' => $admin->id]);
        $this->assertTrue(\App\Models\Notification::where('business_id', $business->id)->where('user_id', $staff->id)->where('type', 'job_assigned')->exists());

        // Accept / reject / notes endpoints.
        $this->post('/admin/submissions/' . $sub->id . '/accept')->assertRedirect();
        $this->assertSame('accepted', $sub->fresh()->status);
        $this->post('/admin/submissions/' . $sub->id . '/notes', ['note' => 'Internal only'])->assertRedirect();
        $this->assertTrue(JobInternalNote::where('job_id', $job->id)->where('note', 'Internal only')->exists());
        $this->post('/admin/submissions/' . $sub->id . '/status', ['status' => 'awaiting_payment', 'note' => 'Please pay'])->assertRedirect();
        $this->assertSame('awaiting_payment', $sub->fresh()->status);

        $this->delete('/admin/staff/' . $staff->id)->assertSessionHasErrors('staff');
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'deleted_at' => null]);

        // Reject shortcut and job details update.
        $this->put('/admin/submissions/' . $sub->id . '/job', ['title' => 'Custom title', 'priority' => 'high', 'price' => 22000, 'due_date' => now()->addDays(2)->toDateString()])->assertRedirect();
        $this->assertSame('Custom title', $job->fresh()->title);
        $this->assertSame('high', $job->fresh()->priority);
        $this->assertSame('22000.00', $job->fresh()->price);

        // Cancel job & staff deletion still blocked? status cancelled clears active jobs => deletion allowed.
        $this->post('/admin/submissions/' . $sub->id . '/status', ['status' => 'cancelled', 'note' => 'Customer cancelled'])->assertRedirect();
        $this->delete('/admin/staff/' . $staff->id)->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $staff->id]);
    }
}
