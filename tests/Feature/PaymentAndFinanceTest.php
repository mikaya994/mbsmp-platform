<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\JobStatusHistory;
use App\Models\Payment;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PaymentAndFinanceTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function makeJob(string $name, float $price = 100): array
    {
        [$business, $admin] = $this->makeBusiness($name);
        $form = $this->makeForm($business, $this->basicSchema(), true);
        $submission = \App\Services\FormEngine::submit($form, $business, \Illuminate\Http\Request::create('/x', 'POST', [
            'customer' => ['name' => 'Pay Customer', 'phone' => '+255711000999'],
            'fields' => ['request_type' => 'New'],
        ]));
        $submission->job->update(['price' => $price]);

        return [$business, $admin, $submission->job->fresh(), $submission];
    }

    public function test_payment_lifecycle_updates_job_status_and_finance_totals()
    {
        [$business, $admin, $job] = $this->makeJob('Pay Co', 100);

        // 1. Record a pending payment (40 of 100).
        $this->actingAs($admin)->post('/admin/payments', [
            'job_id' => $job->id, 'amount_payable' => 100, 'amount_paid' => 40, 'method' => 'cash',
            'payment_date' => now()->toDateString(), 'notes' => 'Deposit',
        ])->assertRedirect();
        $first = Payment::where('job_id', $job->id)->firstOrFail();
        $this->assertSame('pending', $first->status);
        $this->assertSame('pending', $job->fresh()->payment_status);
        $this->assertSame(0.0, FinanceService::income($business->id));

        // 2. Confirm -> partially paid, income 40.
        $this->post('/admin/payments/' . $first->id . '/confirm')->assertRedirect();
        $this->assertSame('partially_paid', $first->fresh()->status);
        $this->assertSame('partially_paid', $job->fresh()->payment_status);
        $this->assertNull($job->fresh()->completed_at);
        $this->assertEqualsWithDelta(40.0, FinanceService::income($business->id), 0.01);
        $this->assertEqualsWithDelta(60.0, FinanceService::outstanding($business->id), 0.01);

        // 3. Second payment recorded + confirmed immediately -> fully paid.
        $this->post('/admin/payments', [
            'job_id' => $job->id, 'amount_payable' => 100, 'amount_paid' => 60, 'method' => 'mobile_money',
            'transaction_ref' => 'MOMO-123', 'payment_date' => now()->toDateString(), 'confirm' => 1,
        ])->assertRedirect();
        $second = Payment::where('job_id', $job->id)->where('method', 'mobile_money')->firstOrFail();
        $this->assertSame('partially_paid', $second->status); // 60 paid against 100 payable on this record
        $this->assertNotNull($second->confirmed_at);
        $this->assertSame('paid', $job->fresh()->payment_status);
        $this->assertSame('payment_confirmed', $job->fresh()->status);
        $this->assertTrue(JobStatusHistory::where('job_id', $job->id)->where('to_status', 'payment_confirmed')->exists());
        $this->assertEqualsWithDelta(100.0, FinanceService::income($business->id), 0.01);
        $this->assertEqualsWithDelta(0.0, FinanceService::outstanding($business->id), 0.01);

        // 4. Refund second payment -> partially paid again.
        $this->post('/admin/payments/' . $second->id . '/refund')->assertRedirect();
        $this->assertSame('refunded', $second->fresh()->status);
        $this->assertSame('partially_paid', $job->fresh()->payment_status);
        $this->assertEqualsWithDelta(40.0, FinanceService::income($business->id), 0.01);

        $this->assertDatabaseHas('activity_logs', ['business_id' => $business->id, 'action' => 'payment.confirmed']);
        $this->assertDatabaseHas('activity_logs', ['business_id' => $business->id, 'action' => 'payment.recorded']);
    }

    public function test_payments_are_scoped_to_the_business_and_confirmation_needs_permission()
    {
        [$business, $admin, $job] = $this->makeJob('Perm Pay Co', 50);
        $staff = $this->makeStaff($business, ['payments.view', 'payments.record']);

        // Staff can record, but the confirm checkbox is ignored without payments.confirm.
        $this->actingAs($staff)->post('/admin/payments', [
            'job_id' => $job->id, 'amount_payable' => 50, 'amount_paid' => 50, 'method' => 'cash',
            'payment_date' => now()->toDateString(), 'confirm' => 1,
        ])->assertRedirect()->assertSessionHas('warning');
        $payment = Payment::where('job_id', $job->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);

        $this->post('/admin/payments/' . $payment->id . '/confirm')->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_other_business_cannot_confirm_or_refund_foreign_payment()
    {
        [$bizA, , $jobA] = $this->makeJob('Owner Co', 20);
        [, $adminB] = $this->makeBusiness('Intruder Co');
        $payment = Payment::create([
            'business_id' => $bizA->id, 'job_id' => $jobA->id, 'amount_payable' => 20, 'amount_paid' => 20, 'method' => 'cash',
            'payment_date' => now()->toDateString(), 'status' => 'pending',
        ]);

        $this->actingAs($adminB)->post('/admin/payments/' . $payment->id . '/confirm')->assertNotFound();
        $this->post('/admin/payments/' . $payment->id . '/refund')->assertNotFound();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_expenses_finance_dashboard_and_report_exports()
    {
        [$business, $admin, $job] = $this->makeJob('Finance Co', 500);
        $this->actingAs($admin);

        $this->post('/admin/expense-categories', ['name' => 'Utilities'])->assertRedirect();
        $cat = \App\Models\ExpenseCategory::where('business_id', $business->id)->where('name', 'Utilities')->firstOrFail();

        $this->post('/admin/expenses', [
            'title' => 'Electricity bill', 'expense_category_id' => $cat->id, 'amount' => 120.50,
            'expense_date' => now()->toDateString(), 'payment_method' => 'cash',
        ])->assertRedirect(route('admin.expenses.index'));
        $this->assertDatabaseHas('expenses', ['business_id' => $business->id, 'title' => 'Electricity bill', 'amount' => 120.50]);

        $this->get('/admin/expenses')->assertOk()->assertSee('Electricity bill');
        $this->get('/admin/finance')->assertOk()->assertSee('Profit / Loss');
        $this->get('/admin/reports')->assertOk()->assertSee('Staff performance');

        $this->get('/admin/reports/export?format=csv')->assertOk();
        $this->get('/admin/reports/export?format=xlsx')->assertOk();
        $this->get('/admin/reports/export?format=pdf')->assertOk();
        $this->get('/super-admin/reports')->assertForbidden();
    }

    public function test_dashboard_and_reports_render_for_business_admin_and_super_admin()
    {
        [$business, $admin] = $this->makeJob('Dash Co', 10);
        $super = $this->makeSuperAdmin();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Total requests');
        $this->actingAs($super)->get('/super-admin')->assertOk()->assertSee('Registered businesses');
        $this->actingAs($super)->get('/super-admin/reports')->assertOk()->assertSee('Business usage statistics');
    }
}
