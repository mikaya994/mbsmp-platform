<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Turns a freshly seeded dataset into the clean production platform:
 *  - removes every sample/demo account, request, job, payment, finance entry and log,
 *  - removes sample businesses that are not kept, keeping the service catalogue
 *    (categories, subcategories, services, forms, expense categories, roles),
 *  - creates the platform owner's real Super Admin account (must change password on first login).
 *
 * Idempotent: running it again once the demo records are gone only ensures the owner exists.
 */
class ProductionSeeder extends Seeder
{
    /** Businesses whose catalogue is kept as the starting catalogue of the real platform. */
    private const KEEP_SLUGS = ['applicationconnect-center', 'autocare-garage-car-hire'];

    /** Transactional / historical tables that are cleared completely (children first). */
    private const PURGE_TABLES = [
        'attachments', 'submission_answers', 'form_submissions',
        'job_assignments', 'job_internal_notes', 'job_status_histories', 'jobs',
        'payments', 'stock_purchases', 'income_transactions', 'expenses', 'cash_openings',
        'financial_audit_logs', 'customers', 'support_tickets', 'notifications',
        'activity_logs', 'account_management_logs', 'email_logs',
        'password_otps', 'password_resets', 'personal_access_tokens', 'user_roles',
    ];

    /** Tenant-scoped structure tables removed together with a dropped sample business. */
    private const BUSINESS_TABLES = [
        'form_conditions', 'form_field_options', 'form_fields', 'form_sections', 'forms',
        'form_templates', 'categories', 'services', 'expense_categories', 'roles',
        'business_brandings', 'business_settings', 'business_subscriptions',
    ];

    public function run(): void
    {
        $ownerEmail = getenv('OWNER_EMAIL') ?: 'digitalservices832@gmail.com';
        $ownerUsername = getenv('OWNER_USERNAME') ?: 'superadmin';
        $ownerName = getenv('OWNER_NAME') ?: 'Platform Super Admin';
        $ownerPassword = getenv('OWNER_PASSWORD') ?: null;

        $ownerExists = User::withTrashed()->where('email', $ownerEmail)->exists();
        $hasSampleData = Business::withoutGlobalScopes()->where('is_demo', true)->exists()
            || User::withTrashed()->where('is_demo', true)->exists()
            || User::withTrashed()->whereIn('email', ['superadmin@mbsmp.test', 'demo.super@mbsmp.test'])->exists();

        if ($ownerExists && ! $hasSampleData) {
            PlatformSetting::set('demo_mode', '0', 'general');

            return;
        }

        $generated = false;
        if (! $ownerPassword) {
            $ownerPassword = $this->generatePassword();
            $generated = true;
        }

        $keepSlugs = self::KEEP_SLUGS;
        $keepBusinesses = Business::withoutGlobalScopes()->whereIn('slug', $keepSlugs)->get();

        DB::transaction(function () use ($keepBusinesses, $ownerEmail, $ownerUsername, $ownerName, $ownerPassword) {
            // 1) Clear every transactional record.
            foreach (self::PURGE_TABLES as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            // 2) Remove all sample users (their credentials were public) and dropped sample businesses.
            $keepIds = $keepBusinesses->pluck('id')->all();
            $dropIds = Business::withoutGlobalScopes()->whereNotIn('id', $keepIds ?: [0])->pluck('id')->all();

            if ($dropIds) {
                $dropRoleIds = DB::table('roles')->whereIn('business_id', $dropIds)->pluck('id')->all();
                if ($dropRoleIds) {
                    DB::table('role_permissions')->whereIn('role_id', $dropRoleIds)->delete();
                }
                foreach (self::BUSINESS_TABLES as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->whereIn('business_id', $dropIds)->delete();
                    }
                }
                User::withTrashed()->whereIn('business_id', $dropIds)->forceDelete();
                DB::table('businesses')->whereIn('id', $dropIds)->delete();
            }
            User::withTrashed()->forceDelete();

            // 3) Promote the kept catalogues to real, active businesses on a 12-month subscription.
            foreach ($keepBusinesses as $business) {
                $business->forceFill([
                    'is_demo' => false,
                    'status' => 'active',
                    'subscription_starts_at' => now()->toDateString(),
                    'subscription_expires_at' => now()->addYear()->toDateString(),
                ])->save();

                DB::table('business_subscriptions')->insert([
                    'business_id' => $business->id,
                    'starts_at' => now()->toDateString(),
                    'expires_at' => now()->addYear()->toDateString(),
                    'action' => 'activated',
                    'previous_expires_at' => null,
                    'note' => 'Production launch subscription',
                    'performed_by' => null,
                    'created_at' => now(),
                ]);
            }

            // 4) Real platform settings.
            PlatformSetting::set('demo_mode', '0', 'general');
            PlatformSetting::set('support_email', $ownerEmail, 'general');

            // 5) The owner's real Super Admin account (forced password change on first login).
            $owner = new User([
                'name' => $ownerName,
                'email' => $ownerEmail,
                'username' => $ownerUsername,
                'phone' => null,
                'role' => User::ROLE_SUPER_ADMIN,
                'business_id' => null,
                'status' => 'active',
                'locale' => 'en',
                'must_change_password' => true,
                'is_demo' => false,
                'email_verified_at' => now(),
            ]);
            $owner->setPlainPassword($ownerPassword);
            $owner->save();
        });

        if ($generated) {
            $this->storeCredentials($ownerEmail, $ownerUsername, $ownerPassword);
        }

        if ($this->command) {
            $this->command->info('Production seed complete. Super Admin: ' . $ownerUsername . ' / ' . $ownerEmail);
            if ($generated) {
                $this->command->info('Initial password written to storage/app/owner-initial-credentials.txt (owner must change it on first login).');
            }
        }
    }

    private function generatePassword(): string
    {
        $symbols = '!@#$%&*?';
        $password = Str::upper(Str::random(3)) . Str::lower(Str::random(5)) . random_int(1000, 9999)
            . $symbols[random_int(0, strlen($symbols) - 1)] . Str::random(4);

        return $password;
    }

    private function storeCredentials(string $email, string $username, string $password): void
    {
        $path = storage_path('app/owner-initial-credentials.txt');
        if (! is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        @file_put_contents($path, "Super Admin credentials (change the password on first login)\nURL: " . rtrim((string) config('app.url'), '/') . "/login\nUsername: {$username}\nEmail: {$email}\nPassword: {$password}\n");
        @chmod($path, 0600);
    }
}
