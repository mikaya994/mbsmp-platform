<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PlatformSetting;
use App\Models\User;
use Database\Seeders\BusinessASeeder;
use Database\Seeders\BusinessBSeeder;
use Database\Seeders\BusinessCSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoService
{
    public static function enabled(): bool
    {
        return (bool) config('demo.enabled', false) || PlatformSetting::get('demo_mode', '0') === '1';
    }

    /** Demo accounts offered on the public demo page and login box. */
    public static function accounts(): array
    {
        return [
            [
                'role' => 'super_admin', 'role_label' => 'Super Admin',
                'name' => 'Demo Super Admin', 'username' => 'demosuper',
                'email' => 'demo.super@mbsmp.test', 'password' => 'Demo@2026',
                'login_route' => 'demo.login', 'login_role' => 'super-admin',
                'permissions' => 'Platform dashboard, businesses, subscriptions, reports, tickets, users & account management, Reset Demo Data. Platform settings are read-only.',
            ],
            [
                'role' => 'business_admin', 'role_label' => 'Business Admin',
                'name' => 'Amina Hassan (ApplicationConnect Center)', 'username' => 'accadmin',
                'email' => 'admin@applicationconnect.test', 'password' => 'Admin@12345',
                'login_route' => 'demo.login', 'login_role' => 'business-admin',
                'permissions' => 'Own business only: dashboard, requests, jobs, customers, payments, income, expenses, cashbook, reports, catalog, form builder, staff, roles, branding and settings (read-only), plus second demo business AutoCare (autocareadmin / Admin@12345).',
            ],
            [
                'role' => 'staff', 'role_label' => 'Staff',
                'name' => 'David Mushi (ApplicationConnect Center)', 'username' => 'accstaff',
                'email' => 'staff@applicationconnect.test', 'password' => 'Staff@12345',
                'login_route' => 'demo.login', 'login_role' => 'staff',
                'permissions' => 'Own business only: assigned requests/jobs, customers, limited finance entry per assigned role. No staff management, roles, settings or platform administration.',
            ],
        ];
    }

    public static function demoUser(string $role): ?User
    {
        $map = [
            'super-admin' => 'demo.super@mbsmp.test',
            'business-admin' => 'admin@applicationconnect.test',
            'staff' => 'staff@applicationconnect.test',
        ];
        if (! isset($map[$role])) {
            return null;
        }

        return User::where('email', $map[$role])->where('status', 'active')->first();
    }

    /**
     * Restore the demo businesses and demo accounts to their seeded state.
     * Non-demo (production) businesses, users and records are never touched.
     */
    public static function reset(User $actor): array
    {
        $demoBusinessIds = Business::withoutGlobalScopes()->where('is_demo', true)->pluck('id')->all();
        $demoUserIds = User::withTrashed()->whereIn('business_id', $demoBusinessIds)->pluck('id')->all();

        $tenantTables = [
            'role_permissions', 'user_roles',
            'submission_answers', 'attachments', 'job_internal_notes', 'job_status_histories', 'job_assignments',
            'jobs', 'form_submissions', 'form_conditions', 'form_field_options', 'form_fields', 'form_sections',
            'forms', 'form_templates', 'services', 'categories', 'customers', 'payments', 'expenses', 'income_transactions',
            'stock_purchases', 'cash_openings', 'financial_audit_logs', 'expense_categories', 'support_tickets',
            'notifications', 'business_subscriptions', 'business_settings', 'business_brandings',
        ];

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($demoBusinessIds, $demoUserIds, $tenantTables, $actor) {
                foreach ($tenantTables as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'business_id')) {
                        DB::table($table)->whereIn('business_id', $demoBusinessIds)->delete();
                    }
                    // role_permissions/user_roles have no business_id; handled below before roles are deleted.
                }
                // Forms/sections/fields sometimes cascade only via parent ids — clean any orphans.
                if ($demoUserIds) {
                    DB::table('user_roles')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $demoUserIds)->delete();
                    DB::table('password_otps')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('notifications')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('support_tickets')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('activity_logs')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('account_management_logs')->whereIn('user_id', $demoUserIds)->delete();
                    DB::table('email_logs')->whereIn('user_id', $demoUserIds)->delete();
                }
                if ($demoBusinessIds) {
                    $roleIds = DB::table('roles')->whereIn('business_id', $demoBusinessIds)->pluck('id')->all();
                    if ($roleIds) {
                        DB::table('role_permissions')->whereIn('role_id', $roleIds)->delete();
                        DB::table('user_roles')->whereIn('role_id', $roleIds)->delete();
                    }
                    DB::table('roles')->whereIn('business_id', $demoBusinessIds)->delete();
                    DB::table('users')->whereIn('business_id', $demoBusinessIds)->delete();
                    DB::table('businesses')->whereIn('id', $demoBusinessIds)->delete();
                    DB::table('activity_logs')->whereIn('business_id', $demoBusinessIds)->delete();
                }

                // Ensure the demo super admin exists and uses the documented demo password.
                User::updateOrCreate(
                    ['email' => 'demo.super@mbsmp.test'],
                    [
                        'name' => 'Demo Super Admin', 'username' => 'demosuper', 'phone' => '+255700000001',
                        'password' => Hash::make('Demo@2026'), 'role' => User::ROLE_SUPER_ADMIN,
                        'business_id' => null, 'status' => 'active', 'is_demo' => true,
                        'must_change_password' => false, 'locale' => 'en',
                    ]
                );

                (new BusinessASeeder())->run();
                (new BusinessBSeeder())->run();
                (new BusinessCSeeder())->run();

                foreach (Business::where('is_demo', true)->get() as $biz) {
                    User::where('business_id', $biz->id)->update(['is_demo' => true]);
                }

                ActivityLogger::log('demo.reset', $actor->name . ' reset the demo data', null, [
                    'demo_businesses' => Business::where('is_demo', true)->count(),
                ]);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return [
            'businesses' => Business::where('is_demo', true)->count(),
            'users' => User::where('is_demo', true)->count(),
            'submissions' => DB::table('form_submissions')->whereIn('business_id', Business::where('is_demo', true)->pluck('id'))->count(),
        ];
    }
}
