<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Sends account-security notification emails through Laravel Mail (configured SMTP/log
 * mailer) and records delivery status in email_logs so delivery can be audited.
 */
class SecurityMailer
{
    public static function send(string $toEmail, string $event, string $subject, string $body, ?User $user = null): EmailLog
    {
        $status = 'sent';
        $error = null;
        $mailer = (string) config('mail.default', 'log');

        try {
            Mail::raw($body, function ($message) use ($toEmail, $subject) {
                $message->to($toEmail)->subject($subject);
            });
            if (in_array($mailer, ['log', 'array'], true)) {
                $status = 'logged';
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = mb_substr($e->getMessage(), 0, 1000);
            report($e);
        }

        return EmailLog::create([
            'user_id' => $user ? $user->id : null,
            'to_email' => $toEmail,
            'subject' => $subject,
            'event' => $event,
            'body' => $body,
            'status' => $status,
            'error' => $error,
            'is_demo' => $user ? $user->isDemo() : false,
            'created_at' => now(),
        ]);
    }

    public static function otp(string $toEmail, string $code, ?User $user = null): EmailLog
    {
        $body = "Your MBSMP password reset verification code is: {$code}\n\n"
            . "This code expires in 5 minutes and can be used only once.\n"
            . "If you did not request a password reset, you can ignore this email.";

        return self::send($toEmail, 'password_reset_otp', 'Your password reset verification code', $body, $user);
    }

    public static function passwordResetLink(User $user, string $link): EmailLog
    {
        $body = "Hello {$user->name},\n\nA secure password reset was initiated for your account.\n"
            . "Open this link to set a new password (valid for 30 minutes):\n{$link}\n\n"
            . "If you did not expect this, contact the platform administrator.";

        return self::send($user->email, 'admin_password_reset', 'Password reset requested by administrator', $body, $user);
    }

    public static function passwordChanged(User $user, bool $wasReset = false): EmailLog
    {
        $body = "Hello {$user->name},\n\nYour MBSMP account password was successfully "
            . ($wasReset ? 'reset' : 'changed') . " on " . now()->format('Y-m-d H:i') . " UTC.\n"
            . "All other active sessions were signed out.\n\n"
            . "If you did not do this, contact the platform administrator immediately.";

        return self::send($user->email, 'password_changed', 'Your password was changed', $body, $user);
    }

    public static function accountStatus(User $user, string $event, string $subject, string $line): EmailLog
    {
        $body = "Hello {$user->name},\n\n{$line}\n\n"
            . "Your account email: {$user->email}\nUsername: " . ($user->username ?: '—') . "\n\n"
            . "Historical records are preserved. Contact the platform administrator for assistance.";

        return self::send($user->email, $event, $subject, $body, $user);
    }
}
