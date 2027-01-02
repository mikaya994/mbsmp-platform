<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessBranding;
use App\Models\BusinessSetting;
use App\Models\BusinessSubscription;
use App\Models\Notification;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SubscriptionService
{
    /**
     * Register a business together with its Business Admin account and initial subscription.
     */
    public static function createBusiness(array $data, User $actor): Business
    {
        return DB::transaction(function () use ($data, $actor) {
            $business = Business::create([
                'name' => $data['name'],
                'slug' => self::uniqueSlug($data['name']),
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => $data['status'] ?? 'active',
                'subscription_starts_at' => $data['subscription_starts_at'],
                'subscription_expires_at' => $data['subscription_expires_at'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            BusinessSetting::create([
                'business_id' => $business->id,
                'currency' => PlatformSetting::get('default_currency', 'TSh'),
                'reference_prefix' => ReferenceNumberService::prefixFor($business),
            ]);

            BusinessBranding::create([
                'business_id' => $business->id,
                'welcome_message' => 'Welcome to ' . $business->name,
                'description' => $data['description'] ?? null,
                'contact_email' => $business->email,
                'contact_phone' => $business->phone,
                'address' => $business->address,
                'published_at' => now(),
            ]);

            $admin = new User([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'username' => $data['admin_username'],
                'phone' => $data['admin_phone'] ?? null,
                'role' => User::ROLE_BUSINESS_ADMIN,
                'business_id' => $business->id,
                'status' => 'active',
                'must_change_password' => ! empty($data['must_change_password']),
            ]);
            $admin->setPlainPassword($data['admin_password']);
            $admin->save();

            if (! empty($data['starter_roles'])) {
                self::createStarterRoles($business);
            }

            BusinessSubscription::create([
                'business_id' => $business->id,
                'starts_at' => $data['subscription_starts_at'],
                'expires_at' => $data['subscription_expires_at'],
                'action' => 'created',
                'note' => 'Initial registration',
                'performed_by' => $actor->id,
                'created_at' => now(),
            ]);

            if ($business->isExpired()) {
                $business->update(['status' => 'expired']);
            }

            ActivityLogger::log('business.created', 'Business "' . $business->name . '" registered with admin ' . $admin->email, $business, [], $business->id);

            if (! empty($data['notify_admin'])) {
                NotificationService::notify(
                    $admin,
                    'business_registered',
                    'Welcome to ' . PlatformSetting::get('platform_name', config('app.name')),
                    'Your business "' . $business->name . '" is ready. Subscription valid until ' . Carbon::parse($data['subscription_expires_at'])->format('M d, Y') . '.',
                    ['business_id' => $business->id],
                    route('admin.dashboard'),
                    $business->id,
                    ['internal', 'mail']
                );
            }

            return $business->fresh();
        });
    }

    public static function createStarterRoles(Business $business): void
    {
        $staffRole = Role::withoutGlobalScopes()->firstOrCreate(
            ['business_id' => $business->id, 'slug' => 'staff'],
            ['name' => 'Staff', 'description' => 'Front-line staff who handle requests and jobs', 'is_system' => true]
        );
        $permissionIds = \App\Models\Permission::whereIn('slug', [
            'requests.view', 'requests.process', 'jobs.view', 'jobs.process', 'files.upload',
            'customers.view', 'payments.view', 'payments.record', 'reports.view',
        ])->pluck('id');
        $staffRole->permissions()->sync($permissionIds);

        $senior = Role::withoutGlobalScopes()->firstOrCreate(
            ['business_id' => $business->id, 'slug' => 'senior-staff'],
            ['name' => 'Senior Staff', 'description' => 'Supervises jobs, assigns work and confirms payments', 'is_system' => true]
        );
        $seniorIds = \App\Models\Permission::whereIn('slug', [
            'requests.view', 'requests.process', 'jobs.view', 'jobs.view_all', 'jobs.process', 'jobs.assign',
            'files.upload', 'customers.view', 'customers.manage', 'payments.view', 'payments.record',
            'payments.confirm', 'finance.view', 'reports.view',
        ])->pluck('id');
        $senior->permissions()->sync($seniorIds);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug($name) ?: 'business';
        $slug = $base;
        $i = 2;
        while (Business::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /** Sync a business status with its expiry date. Returns true if the status changed. */
    public static function syncStatus(Business $business, bool $notify = true): bool
    {
        if (! $business->subscription_expires_at) {
            return false;
        }
        if ($business->status === 'suspended' || $business->status === 'active' && ! $business->isExpired()) {
            return false;
        }
        if ($business->isExpired() && $business->status !== 'expired') {
            $business->update(['status' => 'expired']);
            ActivityLogger::log('business.expired', 'Business "' . $business->name . '" subscription expired', $business, [], $business->id);
            if ($notify) {
                NotificationService::notifyBusinessAdmins(
                    $business,
                    'subscription_expired',
                    'Subscription expired',
                    'The subscription for ' . $business->name . ' expired on ' . $business->subscription_expires_at->format('M d, Y') . '. Contact the platform administrator to renew. Your data is preserved.',
                    [],
                    route('admin.dashboard'),
                    ['internal', 'mail']
                );
                NotificationService::notifySuperAdmins(
                    'business_expired',
                    'Business subscription expired',
                    $business->name . ' expired on ' . $business->subscription_expires_at->format('M d, Y') . '.',
                    ['business_id' => $business->id],
                    route('superadmin.businesses.show', $business->id)
                );
            }

            return true;
        }

        return false;
    }

    /** Expire all due businesses and notify those approaching expiry (7 days or fewer). */
    public static function expireDue(): array
    {
        $expired = 0;
        $expiringSoon = 0;

        Business::where('status', 'active')->get()->each(function (Business $business) use (&$expired, &$expiringSoon) {
            if (self::syncStatus($business)) {
                $expired++;
                return;
            }
            $days = $business->daysUntilExpiry();
            if ($days !== null && $days >= 0 && $days <= 7) {
                $already = Notification::where('business_id', $business->id)
                    ->where('type', 'subscription_expiring')
                    ->where('created_at', '>=', now()->subDay())
                    ->exists();
                if (! $already) {
                    NotificationService::notifyBusinessAdmins(
                        $business,
                        'subscription_expiring',
                        'Subscription expiring soon',
                        'The subscription for ' . $business->name . ' expires in ' . $days . ' day(s) on ' . $business->subscription_expires_at->format('M d, Y') . '.',
                        ['days' => $days],
                        null,
                        ['internal', 'mail']
                    );
                    NotificationService::notifySuperAdmins(
                        'business_expiring',
                        'Business expiring soon',
                        $business->name . ' expires in ' . $days . ' day(s).',
                        ['business_id' => $business->id],
                        route('superadmin.businesses.show', $business->id)
                    );
                    $expiringSoon++;
                }
            }
        });

        return ['expired' => $expired, 'expiring_soon' => $expiringSoon];
    }

    public static function extend(Business $business, Carbon $newStart, Carbon $newExpiry, User $actor, ?string $note = null, string $action = 'extended'): Business
    {
        $previousExpiry = $business->subscription_expires_at;
        $wasSuspended = $business->status === 'suspended';

        $status = $business->status;
        if ($wasSuspended) {
            $status = 'suspended';
            if (in_array($action, ['reactivated', 'activated'], true)) {
                $status = 'active';
            }
        } elseif ($newExpiry->copy()->startOfDay()->lt(now()->startOfDay())) {
            $status = 'expired';
        } else {
            $status = 'active';
        }

        $business->update([
            'subscription_starts_at' => $newStart,
            'subscription_expires_at' => $newExpiry,
            'status' => $status,
        ]);

        BusinessSubscription::create([
            'business_id' => $business->id,
            'starts_at' => $newStart,
            'expires_at' => $newExpiry,
            'action' => $action,
            'previous_expires_at' => $previousExpiry,
            'note' => $note,
            'performed_by' => $actor->id,
            'created_at' => now(),
        ]);

        ActivityLogger::log('business.' . $action, 'Subscription ' . $action . ' for "' . $business->name . '" until ' . $newExpiry->format('M d, Y'), $business, ['previous_expires_at' => $previousExpiry ? $previousExpiry->toDateString() : null], $business->id);

        NotificationService::notifyBusinessAdmins(
            $business,
            'subscription_' . $action,
            'Subscription updated',
            'Your subscription for ' . $business->name . ' is now valid until ' . $newExpiry->format('M d, Y') . '.',
            [],
            route('admin.dashboard'),
            ['internal', 'mail']
        );

        return $business->fresh();
    }

    public static function suspend(Business $business, User $actor, ?string $note = null): Business
    {
        $business->update(['status' => 'suspended']);

        BusinessSubscription::create([
            'business_id' => $business->id,
            'starts_at' => $business->subscription_starts_at ?? now()->toDateString(),
            'expires_at' => $business->subscription_expires_at ?? now()->toDateString(),
            'action' => 'suspended',
            'previous_expires_at' => $business->subscription_expires_at,
            'note' => $note,
            'performed_by' => $actor->id,
            'created_at' => now(),
        ]);

        ActivityLogger::log('business.suspended', 'Business "' . $business->name . '" suspended', $business, ['note' => $note], $business->id);

        return $business->fresh();
    }

    public static function activate(Business $business, User $actor, ?string $note = null): Business
    {
        $status = ($business->subscription_expires_at && $business->subscription_expires_at->lt(now()->startOfDay())) ? 'expired' : 'active';
        $business->update(['status' => $status]);

        BusinessSubscription::create([
            'business_id' => $business->id,
            'starts_at' => $business->subscription_starts_at ?? now()->toDateString(),
            'expires_at' => $business->subscription_expires_at ?? now()->addYear()->toDateString(),
            'action' => 'activated',
            'previous_expires_at' => $business->subscription_expires_at,
            'note' => $note,
            'performed_by' => $actor->id,
            'created_at' => now(),
        ]);

        ActivityLogger::log('business.activated', 'Business "' . $business->name . '" activated', $business, [], $business->id);

        return $business->fresh();
    }
}
