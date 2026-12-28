<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\Business;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /**
     * @param array<int, string> $channels  internal, mail, whatsapp
     */
    public static function notify(User $user, string $type, string $title, string $message, array $data = [], ?string $actionUrl = null, ?int $businessId = null, array $channels = ['internal']): Notification
    {
        $notification = Notification::create([
            'business_id' => $businessId ?? $user->business_id,
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data ?: null,
            'action_url' => $actionUrl,
            'channels' => $channels,
        ]);

        if (in_array('mail', $channels, true) && $user->email && ! in_array($user->status, ['disabled'], true)) {
            try {
                Mail::to($user->email)->send(new NotificationMail($title, $message, $actionUrl));
            } catch (\Throwable $e) {
                Log::warning('Notification mail failed: ' . $e->getMessage());
            }
        }

        if (in_array('whatsapp', $channels, true)) {
            // Placeholder for a future WhatsApp provider integration (Meta Cloud API, Twilio, ...).
            Log::channel('single')->info('[whatsapp-outbox] ' . ($user->phone ?: 'no-phone') . ' | ' . $title . ' | ' . $message);
        }

        return $notification;
    }

    public static function notifyBusinessAdmins(Business $business, string $type, string $title, string $message, array $data = [], ?string $actionUrl = null, array $channels = ['internal']): void
    {
        $admins = User::where('business_id', $business->id)
            ->where('role', User::ROLE_BUSINESS_ADMIN)
            ->where('status', 'active')
            ->get();

        foreach ($admins as $admin) {
            self::notify($admin, $type, $title, $message, $data, $actionUrl, $business->id, $channels);
        }
    }

    /** Notify every active business user whose role grants the permission. */
    public static function notifyPermission(int $businessId, string $permission, string $type, string $title, string $message, array $data = [], ?string $actionUrl = null, array $channels = ['internal']): void
    {
        $users = User::where('business_id', $businessId)
            ->whereIn('role', [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF])
            ->where('status', 'active')
            ->get();

        foreach ($users as $user) {
            if ($user->hasPermission($permission)) {
                self::notify($user, $type, $title, $message, $data, $actionUrl, $businessId, $channels);
            }
        }
    }

    public static function notifySuperAdmins(string $type, string $title, string $message, array $data = [], ?string $actionUrl = null, array $channels = ['internal']): void
    {
        foreach (User::where('role', User::ROLE_SUPER_ADMIN)->where('status', 'active')->get() as $admin) {
            self::notify($admin, $type, $title, $message, $data, $actionUrl, null, $channels);
        }
    }
}
