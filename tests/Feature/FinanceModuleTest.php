<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CashOpening;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAuditLog;
use App\Models\IncomeTransaction;
use App\Models\Service;
use App\Models\StockPurchase;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function makeService(Business $business, string $name, array $extra = []): Service
    {
        $category = $this->makeCategory($business, $name . ' Category');

        return Service::create(array_merge([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'is_active' => true,
        ], $extra));
    }

    private function makeExpenseCategory(Business $business, string $name): ExpenseCategory
    {
        return ExpenseCategory::create(['business_id' => $business->id, 'name' => $name, 'is_active' => true]);
    }

    public function test_income_is_recorded_against_dynamic_services_with_multiple_entries_per_day_and_tenant_isolation()
    {
        [$bizA, $adminA] = $this->makeBusiness('Stationery Hub');
        [$bizB, $adminB] = $this->makeBusiness('Wifi Point');
        $printing = $this->makeService($bizA, 'Printing');
        $binding = $this->makeService($bizA, 'Binding');
        $vouchers = $this->makeService($bizB, 'Voucher Sales');

        // The create form only lists the logged-in business's own services.
        $this->actingAs($adminA)->get('/admin/finance/income/create')
            ->assertOk()->assertSee('Printing')->assertSee('Binding')->assertDontSee('Voucher Sales');

        // Two transactions for the same service on the same day, plus one for another service.
        $day = '2026-12-20';
        $this->post('/admin/finance/income', ['service_id' => $printing->id, 'amount' => 120, 'transaction_at' => $day . ' 09:15', 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/finance/income', ['service_id' => $printing->id, 'amount' => 80, 'transaction_at' => $day . ' 14:40', 'payment_method' => 'mobile_money', 'reference' => 'MOMO-77'])->assertRedirect();
        $this->post('/admin/finance/income', ['service_id' => $binding->id, 'amount' => 50.50, 'transaction_at' => $day . ' 16:00', 'payment_method' => 'bank', 'description' => 'Thesis binding'])->assertRedirect();

        $this->assertSame(3, IncomeTransaction::where('business_id', $bizA->id)->count());
        $this->assertSame(2, IncomeTransaction::where('service_id', $printing->id)->count());
        $tx = IncomeTransaction::where('reference', 'MOMO-77')->firstOrFail();
        $this->assertSame($bizA->id, (int) $tx->business_id);
        $this->assertSame($adminA->id, (int) $tx->recorded_by);
        $this->assertSame('Printing', $tx->service_name);
        $this->assertSame('posted', $tx->status);

        $dayStart = \Carbon\Carbon::parse($day)->startOfDay();
        $this->assertEqualsWithDelta(250.50, FinanceService::incomeLedger($bizA->id, $dayStart, $dayStart), 0.01);
        $this->assertEqualsWithDelta(200.0, FinanceService::incomeLedger($bizA->id, $dayStart, $dayStart, ['service_id' => $printing->id]), 0.01);
        $this->assertEqualsWithDelta(0.0, FinanceService::incomeLedger($bizB->id, $dayStart, $dayStart), 0.01);

        // A foreign service cannot be used for business A's income.
        $this->actingAs($adminA)->post('/admin/finance/income', [
            'service_id' => $vouchers->id, 'amount' => 10, 'transaction_at' => $day . ' 10:00', 'payment_method' => 'cash',
        ])->assertSessionHasErrors('service_id');

        // Business B's income list never shows business A records.
        $this->actingAs($adminB)->get('/admin/finance/income')->assertOk()->assertDontSee('MOMO-77');
        $this->assertSame(0, IncomeTransaction::where('business_id', $bizB->id)->count());
    }

    public function test_editing_and_reversing_income_keeps_audit_trail_and_reversed_rows_are_excluded_from_totals()
    {
        [$business, $admin] = $this->makeBusiness('Audit Stationers');
        $service = $this->makeService($business, 'Photocopy');
        $day = '2026-12-20';
        $this->actingAs($admin)->post('/admin/finance/income', [
            'service_id' => $service->id, 'amount' => 40, 'transaction_at' => $day . ' 08:00', 'payment_method' => 'cash',
        ])->assertRedirect();
        $tx = IncomeTransaction::where('business_id', $business->id)->firstOrFail();

        $this->put('/admin/finance/income/' . $tx->id, [
            'service_id' => $service->id, 'amount' => 45, 'transaction_at' => $day . ' 08:05', 'payment_method' => 'mobile_money',
        ])->assertRedirect();
        $this->assertEqualsWithDelta(45.0, (float) $tx->fresh()->amount, 0.01);
        $this->assertSame('mobile_money', $tx->fresh()->payment_method);

        $this->post('/admin/finance/income/' . $tx->id . '/reverse', ['reversal_reason' => 'Duplicate entry'])->assertRedirect();
        $tx->refresh();
        $this->assertSame('reversed', $tx->status);
        $this->assertSame($admin->id, (int) $tx->reversed_by);
        $this->assertNotNull($tx->reversed_at);
        $this->assertSame('Duplicate entry', $tx->reversal_reason);
        $this->assertEqualsWithDelta(0.0, FinanceService::incomeLedger($business->id, \Carbon\Carbon::parse($day), \Carbon\Carbon::parse($day)), 0.01);

        // Audit rows cover created, updated (before/after) and reversed.
        $audit = FinancialAuditLog::where('business_id', $business->id)->where('auditable_id', $tx->id)->get();
        $this->assertEqualsCanonicalizing(['created', 'updated', 'reversed'], $audit->pluck('action')->all());
        $update = $audit->firstWhere('action', 'updated');
        $this->assertSame(40.0, (float) $update->changes['before']['amount']);
        $this->assertSame(45.0, (float) $update->changes['after']['amount']);
        $this->assertTrue(\App\Models\ActivityLog::where('business_id', $business->id)->where('action', 'income.reversed')->exists());

        // Reversed rows are locked and cannot be edited or reversed again.
        $this->put('/admin/finance/income/' . $tx->id, [
            'service_id' => $service->id, 'amount' => 99, 'transaction_at' => $day . ' 09:00', 'payment_method' => 'cash',
        ])->assertSessionHas('warning');
        $this->post('/admin/finance/income/' . $tx->id . '/reverse')->assertSessionHas('warning');
        $this->assertEqualsWithDelta(45.0, (float) $tx->fresh()->amount, 0.01);
        $this->assertSame(1, FinancialAuditLog::where('auditable_id', $tx->id)->where('action', 'reversed')->count());
    }

    public function test_income_permissions_are_granular_and_foreign_transactions_are_not_found()
    {
        [$business, $admin] = $this->makeBusiness('Perm Stationers');
        [, $adminB] = $this->makeBusiness('Other Stationers');
        $service = $this->makeService($business, 'Lamination');
        $day = '2026-12-20 11:00';

        $viewer = $this->makeStaff($business, ['finance.view']);
        $recorder = $this->makeStaff($business, ['finance.view', 'finance.income.record']);
        $editor = $this->makeStaff($business, ['finance.view', 'finance.income.record', 'finance.income.manage']);
        $approver = $this->makeStaff($business, ['finance.view', 'finance.approve']);

        // View-only staff cannot record.
        $this->actingAs($viewer)->get('/admin/finance/income')->assertOk();
        $this->get('/admin/finance/income/create')->assertForbidden();
        $this->post('/admin/finance/income', ['service_id' => $service->id, 'amount' => 15, 'transaction_at' => $day, 'payment_method' => 'cash'])->assertForbidden();

        // Recorder can record but not edit or reverse.
        $this->actingAs($recorder)->post('/admin/finance/income', ['service_id' => $service->id, 'amount' => 15, 'transaction_at' => $day, 'payment_method' => 'cash'])->assertRedirect();
        $tx = IncomeTransaction::where('business_id', $business->id)->firstOrFail();
        $this->get('/admin/finance/income/' . $tx->id . '/edit')->assertForbidden();
        $this->post('/admin/finance/income/' . $tx->id . '/reverse')->assertForbidden();

        // Editor can edit, still cannot reverse; approver can reverse.
        $this->actingAs($editor)->put('/admin/finance/income/' . $tx->id, ['service_id' => $service->id, 'amount' => 20, 'transaction_at' => $day, 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/finance/income/' . $tx->id . '/reverse')->assertForbidden();
        $this->actingAs($approver)->post('/admin/finance/income/' . $tx->id . '/reverse')->assertRedirect();
        $this->assertSame('reversed', $tx->fresh()->status);

        // Another business's admin cannot touch the transaction (404, not 403).
        $this->actingAs($adminB)->get('/admin/finance/income/' . $tx->id . '/edit')->assertNotFound();
        $this->put('/admin/finance/income/' . $tx->id, ['service_id' => $service->id, 'amount' => 1, 'transaction_at' => $day, 'payment_method' => 'cash'])->assertNotFound();
        $this->post('/admin/finance/income/' . $tx->id . '/reverse')->assertNotFound();
    }

    public function test_expenses_support_categories_supplier_attachment_reversal_and_defaults()
    {
        Storage::fake('local');
        [$business, $admin] = $this->makeBusiness('Expense Co');
        [$otherBiz] = $this->makeBusiness('Foreign Co');
        $ownCategory = $this->makeExpenseCategory($business, 'Transport');
        $otherCategory = $this->makeExpenseCategory($otherBiz, 'Rent');

        $this->actingAs($admin)->post('/admin/expenses', [
            'title' => 'Daladala fare', 'expense_category_id' => $ownCategory->id, 'amount' => 12.5,
            'expense_date' => '2026-12-20', 'expense_time' => '08:30', 'payment_method' => 'cash',
            'supplier' => 'Mwenge Bus', 'reference' => 'RCPT-1',
            'attachment' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $expense = Expense::where('business_id', $business->id)->firstOrFail();
        $this->assertSame('posted', $expense->status);
        $this->assertSame('Mwenge Bus', $expense->supplier);
        $this->assertNotNull($expense->attachment_path);
        Storage::disk('local')->assertExists($expense->attachment_path);
        $this->actingAs($admin)->get('/admin/finance/expenses/' . $expense->id . '/attachment')->assertOk();

        // Cross-tenant category is rejected by scoped validation rules.
        $this->post('/admin/expenses', [
            'title' => 'Foreign cat', 'expense_category_id' => $otherCategory->id, 'amount' => 5,
            'expense_date' => '2026-12-20', 'payment_method' => 'cash',
        ])->assertSessionHasErrors('expense_category_id');

        // Another business cannot download the receipt or reverse the expense.
        [, $adminB] = [$otherBiz, $otherBiz->adminUsers()->first()];
        $this->actingAs($adminB)->get('/admin/finance/expenses/' . $expense->id . '/attachment')->assertNotFound();
        $this->post('/admin/finance/expenses/' . $expense->id . '/reverse')->assertNotFound();

        // Reversal hides the expense from totals but keeps the row + audit.
        $this->actingAs($admin)->post('/admin/finance/expenses/' . $expense->id . '/reverse', ['reversal_reason' => 'Entered twice'])->assertRedirect();
        $this->assertSame('reversed', $expense->fresh()->status);
        $this->assertEqualsWithDelta(0.0, FinanceService::operatingExpenses($business->id), 0.01);
        $this->assertDatabaseHas('financial_audit_logs', ['business_id' => $business->id, 'auditable_id' => $expense->id, 'action' => 'reversed']);

        // Suggested defaults can be installed once and create the sample categories.
        $this->actingAs($admin)->post('/admin/expense-categories/defaults')->assertRedirect();
        $this->assertSame(count(ExpenseCategory::DEFAULTS), ExpenseCategory::where('business_id', $business->id)->count());
        $this->post('/admin/expense-categories/defaults')->assertRedirect();
        $this->assertSame(count(ExpenseCategory::DEFAULTS), ExpenseCategory::where('business_id', $business->id)->count());
        $this->assertSame(1, ExpenseCategory::withoutGlobalScopes()->where('business_id', $otherBiz->id)->count());
    }

    public function test_stock_purchases_are_tracked_separately_from_operating_profit_but_count_in_cash_movement()
    {
        Storage::fake('local');
        [$business, $admin] = $this->makeBusiness('Stock Co');
        $service = $this->makeService($business, 'Voucher Sales');
        $cat = $this->makeExpenseCategory($business, 'Stock and Product Purchases');
        $day = '2026-12-20';

        $this->actingAs($admin)->post('/admin/finance/income', ['service_id' => $service->id, 'amount' => 500, 'transaction_at' => $day . ' 10:00', 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/expenses', ['title' => 'Lunch', 'amount' => 50, 'expense_date' => $day, 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/finance/purchases', [
            'product_name' => 'Wi-Fi routers', 'quantity' => 3, 'unit_price' => 100, 'unit' => 'piece',
            'expense_category_id' => $cat->id, 'supplier' => 'NetSupply', 'purchase_date' => $day,
            'payment_status' => 'partial', 'amount_paid' => 100, 'payment_method' => 'bank', 'reference' => 'PO-9',
            'receipt' => UploadedFile::fake()->create('invoice.pdf', 30, 'application/pdf'),
        ])->assertRedirect();

        $purchase = StockPurchase::where('business_id', $business->id)->firstOrFail();
        $this->assertSame('partial', $purchase->payment_status);
        $this->assertEqualsWithDelta(300.0, (float) $purchase->total_cost, 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $purchase->amount_paid, 0.01);
        $this->assertEqualsWithDelta(200.0, $purchase->balanceDue(), 0.01);
        $this->assertNotNull($purchase->receipt_path);
        $this->assertSame($business->id, (int) $purchase->business_id);
        $this->assertSame($admin->id, (int) $purchase->recorded_by);
        $this->get('/admin/finance/purchases/' . $purchase->id . '/receipt')->assertOk();
        $this->get('/admin/finance/purchases')->assertOk()->assertSee('Wi-Fi routers')->assertSee('300.00');
        $this->get('/admin/finance/purchases?payment_status=partial&category_id=' . $cat->id)->assertOk()->assertSee('Wi-Fi routers');

        $date = \Carbon\Carbon::parse($day);
        $book = FinanceService::cashbook($business->id, $date);
        $this->assertEqualsWithDelta(500.0, $book['income'], 0.01);
        $this->assertEqualsWithDelta(50.0, $book['expenses'], 0.01);
        $this->assertEqualsWithDelta(100.0, $book['stock_paid'], 0.01);
        $this->assertEqualsWithDelta(350.0, $book['net'], 0.01);
        $this->assertEqualsWithDelta(350.0, $book['closing'], 0.01);
        $this->assertEqualsWithDelta(200.0, $book['outstanding'] - FinanceService::outstanding($business->id), 0.01);

        $report = FinanceService::financialReport($business->id, $date, $date, 'daily');
        $this->assertEqualsWithDelta(500.0, $report['totals']['revenue'], 0.01);
        $this->assertEqualsWithDelta(50.0, $report['totals']['operating_expenses'], 0.01);
        $this->assertEqualsWithDelta(450.0, $report['totals']['operating_profit'], 0.01);
        $this->assertEqualsWithDelta(300.0, $report['totals']['stock_purchases'], 0.01);
        $this->assertEqualsWithDelta(450.0, $report['totals']['operating_profit'], 0.01, 'Stock purchases must not be deducted as COGS from operating profit');
        $this->assertEqualsWithDelta(100.0, $report['totals']['stock_purchases_paid'], 0.01);
        $this->assertEqualsWithDelta(350.0, $report['totals']['net_cash_movement'], 0.01);
        $this->assertEqualsWithDelta(200.0, $report['totals']['stock_purchases_outstanding'], 0.01);

        // Reversing the purchase removes it from stock totals and cash movement.
        $this->post('/admin/finance/purchases/' . $purchase->id . '/reverse', ['reversal_reason' => 'Returned to supplier'])->assertRedirect();
        $this->assertSame('reversed', $purchase->fresh()->status);
        $after = FinanceService::financialReport($business->id, $date, $date, 'daily');
        $this->assertEqualsWithDelta(0.0, $after['totals']['stock_purchases'], 0.01);
        $this->assertEqualsWithDelta(450.0, $after['totals']['net_cash_movement'], 0.01);
    }

    public function test_cashbook_carries_opening_balance_forward_and_applies_filters()
    {
        [$business, $admin] = $this->makeBusiness('Cashbook Co');
        $printing = $this->makeService($business, 'Printing');
        $binding = $this->makeService($business, 'Binding');
        $food = $this->makeExpenseCategory($business, 'Food');
        $staff = $this->makeStaff($business, ['finance.view', 'finance.income.record', 'finance.manage']);

        $this->actingAs($admin)->post('/admin/finance/cashbook/opening', [
            'opening_date' => '2026-12-20', 'opening_balance' => 1000, 'note' => 'Drawer count',
        ])->assertRedirect();
        $this->assertTrue(CashOpening::where('business_id', $business->id)->whereDate('opening_date', '2026-12-20')->exists());

        // Day 1: income 300 (printing 200 + binding 100), expense 50, stock purchase paid 40.
        $this->post('/admin/finance/income', ['service_id' => $printing->id, 'amount' => 200, 'transaction_at' => '2026-12-20 09:00', 'payment_method' => 'cash'])->assertRedirect();
        $this->actingAs($staff)->post('/admin/finance/income', ['service_id' => $binding->id, 'amount' => 100, 'transaction_at' => '2026-12-20 11:00', 'payment_method' => 'mobile_money'])->assertRedirect();
        $this->actingAs($admin)->post('/admin/expenses', ['title' => 'Snacks', 'expense_category_id' => $food->id, 'amount' => 50, 'expense_date' => '2026-12-20', 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/finance/purchases', ['product_name' => 'Toner', 'quantity' => 1, 'unit_price' => 40, 'purchase_date' => '2026-12-20', 'payment_status' => 'paid', 'payment_method' => 'cash'])->assertRedirect();

        $day1 = FinanceService::cashbook($business->id, \Carbon\Carbon::parse('2026-12-20'));
        $this->assertEqualsWithDelta(1000.0, $day1['opening'], 0.01);
        $this->assertEqualsWithDelta(300.0, $day1['income'], 0.01);
        $this->assertEqualsWithDelta(50.0, $day1['expenses'], 0.01);
        $this->assertEqualsWithDelta(40.0, $day1['stock_paid'], 0.01);
        $this->assertEqualsWithDelta(210.0, $day1['net'], 0.01);
        $this->assertEqualsWithDelta(1210.0, $day1['closing'], 0.01);

        // Day 2 opens at day 1's closing.
        $day2 = FinanceService::cashbook($business->id, \Carbon\Carbon::parse('2026-12-21'));
        $this->assertEqualsWithDelta(1210.0, $day2['opening'], 0.01);
        $this->assertEqualsWithDelta(1210.0, $day2['closing'], 0.01);

        // Filtering by service keeps income for that service only and excludes expenses/purchases.
        $byService = FinanceService::cashbook($business->id, \Carbon\Carbon::parse('2026-12-20'), ['service_id' => $printing->id]);
        $this->assertEqualsWithDelta(200.0, $byService['income'], 0.01);
        $this->assertEqualsWithDelta(0.0, $byService['expenses'], 0.01);
        $this->assertEqualsWithDelta(0.0, $byService['stock_paid'], 0.01);
        $this->assertEqualsWithDelta(200.0, $byService['net'], 0.01);

        // Filtering by category keeps that category's expenses only, and by staff keeps their recorded income.
        $byCategory = FinanceService::cashbook($business->id, \Carbon\Carbon::parse('2026-12-20'), ['category_id' => $food->id]);
        $this->assertEqualsWithDelta(50.0, $byCategory['expenses'], 0.01);
        $this->assertEqualsWithDelta(0.0, $byCategory['income'], 0.01);
        $this->assertEqualsWithDelta(-50.0, $byCategory['net'], 0.01);
        $byStaff = FinanceService::cashbook($business->id, \Carbon\Carbon::parse('2026-12-20'), ['staff_id' => $staff->id]);
        $this->assertEqualsWithDelta(100.0, $byStaff['income'], 0.01);
        $this->assertEqualsWithDelta(0.0, $byStaff['expenses'], 0.01);

        // The cashbook page renders with the computed figures and respects tenant isolation.
        $this->actingAs($admin)->get('/admin/finance/cashbook?date=2026-12-20')->assertOk()->assertSee('1,210.00');
        [, $adminB] = $this->makeBusiness('Other Cash Co');
        $this->actingAs($adminB)->get('/admin/finance/cashbook?date=2026-12-20')->assertOk()->assertDontSee('1,210.00');
    }

    public function test_financial_reports_render_and_export_pdf_excel_and_csv()
    {
        [$business, $admin] = $this->makeBusiness('Report Co');
        $service = $this->makeService($business, 'Photo Printing');
        $this->actingAs($admin)->post('/admin/finance/income', ['service_id' => $service->id, 'amount' => 250, 'transaction_at' => '2026-12-20 11:00', 'payment_method' => 'mobile_money'])->assertRedirect();
        $this->post('/admin/expenses', ['title' => 'Electricity', 'amount' => 100, 'expense_date' => '2026-12-20', 'payment_method' => 'cash'])->assertRedirect();
        $this->post('/admin/finance/purchases', ['product_name' => 'Photo paper', 'quantity' => 5, 'unit_price' => 20, 'purchase_date' => '2026-12-20', 'payment_status' => 'paid', 'payment_method' => 'cash'])->assertRedirect();

        $query = '?period=monthly&from=2026-12-01&to=2026-12-31';
        $this->get('/admin/finance/reports' . $query)->assertOk()
            ->assertSee('Revenue (service income)')->assertSee('Stock & product purchases')->assertSee('Photo Printing');

        $pdf = $this->get('/admin/finance/reports/export' . $query . '&format=pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $xlsx = $this->get('/admin/finance/reports/export' . $query . '&format=xlsx');
        $xlsx->assertOk();
        $this->assertStringContainsString('.xlsx', $xlsx->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $csv = $this->get('/admin/finance/reports/export' . $query . '&format=csv');
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Revenue (service income)', $content);
        $this->assertStringContainsString('Stock purchases', $content);
        $this->assertStringContainsString('Photo Printing', $content);

        // A staff member without finance.reports.view cannot open or export reports.
        $staff = $this->makeStaff($business, ['finance.view']);
        $this->actingAs($staff)->get('/admin/finance/reports')->assertForbidden();
        $this->get('/admin/finance/reports/export' . $query . '&format=csv')->assertForbidden();
    }
}
