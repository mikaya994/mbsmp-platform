<?php

namespace App\Services;

use App\Models\AccountManagementLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountSecurityService
{
    public static function block(User $user, User $actor, string $reason, string $status = 'blocked'): void
    {
        self::assertCanChangeStatus($user, $actor, $status);
        $previous = $user->status;

        DB::transaction(function () use ($user, $actor, $reason, $status, $previous) {
            $user->forceFill($status === 'suspended' ? [
                'status' => 'suspended', 'suspended_at' => now(), 'suspended_by' => $actor->id, 'suspend_reason' => $reason,
            ] : [
                'status' => 'blocked', 'blocked_at' => now(), 'blocked_by' => $actor->id, 'block_reason' => $reason,
            ])->save();
            $user->revokeSessions(true);

            self::record($user, $status === 'suspended' ? 'suspended' : 'blocked', $previous, $user->status, $reason, $actor);
        });

        ActivityLogger::log('account.' . $status, $actor->name . ' ' . $status . ' account of ' . ($user->username ?: $user->email) . ': ' . $reason, $user, ['reason' => $reason]);
        SecurityMailer::accountStatus(
            $user,
            'account_' . $status,
            $status === 'suspended' ? 'Your account has been suspended' : 'Your account has been blocked',
            'Your account has been ' . $status . ' by the platform administrator. Reason: ' . $reason
        );
    }

    public static function unblock(User $user, User $actor, ?string $reason = null): void
    {
        $previous = $user->status;
        $user->forceFill([
            'status' => 'active', 'blocked_at' => null, 'blocked_by' => null, 'block_reason' => null,
            'suspended_at' => null, 'suspended_by' => null, 'suspend_reason' => null,
        ])->save();
        self::record($user, 'unblocked', $previous, 'active', $reason, $actor);
        ActivityLogger::log('account.unblocked', $actor->name . ' unblocked account ' . ($user->username ?: $user->email), $user);
        SecurityMailer::accountStatus($user, 'account_unblocked', 'Your account has been reactivated', 'Your account has been unblocked and access has been restored.');
    }

    public static function disable(User $user, User $actor, string $reason): void
    {
        self::assertCanChangeStatus($user, $actor, 'disabled');
        $previous = $user->status;
        $user->forceFill([
            'status' => 'disabled', 'disabled_at' => now(), 'disabled_by' => $actor->id, 'disable_reason' => $reason,
        ])->save();
        $user->revokeSessions(true);
        self::record($user, 'disabled', $previous, 'disabled', $reason, $actor);
        ActivityLogger::log('account.disabled', $actor->name . ' deactivated account ' . ($user->username ?: $user->email), $user);
        SecurityMailer::accountStatus($user, 'account_deactivated', 'Your account has been deactivated', 'Your account has been deactivated by the platform administrator. Reason: ' . $reason);
    }

    public static function restore(User $user, User $actor, ?string $reason = null): void
    {
        $previous = $user->status;
        $user->forceFill([
            'status' => 'active', 'disabled_at' => null, 'disabled_by' => null, 'disable_reason' => null,
            'blocked_at' => null, 'blocked_by' => null, 'block_reason' => null,
        ])->save();
        self::record($user, 'restored', $previous, 'active', $reason, $actor);
        ActivityLogger::log('account.restored', $actor->name . ' restored account ' . ($user->username ?: $user->email), $user);
        SecurityMailer::accountStatus($user, 'account_restored', 'Your account has been restored', 'Your account has been restored and access has been re-enabled.');
    }

    public static function record(User $user, string $action, ?string $previous, ?string $next, ?string $reason, ?User $actor): AccountManagementLog
    {
        return AccountManagementLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'previous_status' => $previous,
            'new_status' => $next,
            'reason' => $reason,
            'performed_by' => $actor ? $actor->id : null,
            'ip_address' => request() ? request()->ip() : null,
            'created_at' => now(),
        ]);
    }

    public static function initiatePasswordReset(User $user, User $actor, bool $requireChange): void
    {
        $token = OtpService::issueResetToken($user);
        $user->forceFill([
            'password_reset_requested_at' => now(),
            'password_reset_requested_by' => $actor->id,
            'must_change_password' => $requireChange ? true : $user->must_change_password,
        ])->save();

        $link = route('password.reset', ['token' => $token, 'email' => $user->email]);
        SecurityMailer::passwordResetLink($user, $link);
        self::record($user, 'password_reset_initiated', $user->status, $user->status, 'Password reset link sent to ' . $user->email, $actor);
        ActivityLogger::log('account.password_reset_initiated', $actor->name . ' initiated a password reset for ' . ($user->username ?: $user->email), $user, ['require_change' => $requireChange]);
    }

    private static function assertCanChangeStatus(User $user, User $actor, string $newStatus): void
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages(['account' => 'You cannot change the status of your own account.']);
        }
        if ($newStatus === 'disabled' && $actor->isDemo() && ! $user->isDemo()) {
            throw ValidationException::withMessages(['account' => 'Demo accounts cannot modify production accounts.']);
        }
        if ($user->isSuperAdmin() && in_array($newStatus, ['blocked', 'suspended', 'disabled'], true)) {
            $otherActiveSupers = User::where('role', User::ROLE_SUPER_ADMIN)
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveSupers === 0) {
                throw ValidationException::withMessages(['account' => 'At least one active Super Admin account must remain.']);
            }
        }
    }
}
