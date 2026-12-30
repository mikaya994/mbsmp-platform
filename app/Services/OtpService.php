<?php

namespace App\Services;

use App\Models\PasswordOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * One-time verification codes for password recovery.
 * Codes are stored hashed (bcrypt), expire after 5 minutes, are single-use,
 * burn after 5 wrong attempts, and previous codes are invalidated on resend.
 */
class OtpService
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_PER_HOUR = 5;
    public const RESET_TOKEN_TTL_MINUTES = 30;

    /**
     * Request an OTP. The caller must always return a generic response, whether
     * or not the account exists, so the endpoint never reveals account membership.
     */
    public static function request(string $email, ?string $ip = null): bool
    {
        $email = mb_strtolower(trim($email));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || $user->status === 'disabled') {
            return false;
        }

        $hourKey = 'otp-hour|' . sha1($email);
        if (RateLimiter::tooManyAttempts($hourKey, self::MAX_PER_HOUR)) {
            return false;
        }

        $latest = PasswordOtp::where('email', $email)
            ->where('purpose', 'password_reset')
            ->orderByDesc('id')
            ->first();

        if ($latest && $latest->last_sent_at && $latest->last_sent_at->gt(now()->subSeconds(self::RESEND_COOLDOWN_SECONDS))) {
            return false;
        }

        // Invalidate every previous active code for this address.
        PasswordOtp::where('email', $email)
            ->where('purpose', 'password_reset')
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordOtp::create([
            'user_id' => $user->id,
            'email' => $email,
            'purpose' => 'password_reset',
            'otp_hash' => Hash::make($code),
            'attempts' => 0,
            'max_attempts' => self::MAX_ATTEMPTS,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'last_sent_at' => now(),
            'request_ip' => $ip,
        ]);

        RateLimiter::hit($hourKey, 3600);
        SecurityMailer::otp($user->email, $code, $user);
        ActivityLogger::log('auth.password_otp_requested', 'Password reset verification code sent to ' . $user->email, $user);

        return true;
    }

    /** @return array{ok: bool, token: ?string, message: string} */
    public static function verify(string $email, string $code): array
    {
        $email = mb_strtolower(trim($email));
        $fail = ['ok' => false, 'token' => null, 'message' => 'Invalid or expired verification code.'];

        $otp = PasswordOtp::where('email', $email)
            ->where('purpose', 'password_reset')
            ->orderByDesc('id')
            ->first();

        if (! $otp || $otp->isConsumed() || $otp->isExpired() || $otp->attempts >= $otp->max_attempts) {
            return $fail;
        }

        $code = trim($code);
        if (strlen($code) !== 6 || ! ctype_digit($code) || ! Hash::check($code, $otp->otp_hash)) {
            $otp->attempts = $otp->attempts + 1;
            if ($otp->attempts >= $otp->max_attempts) {
                $otp->consumed_at = now();
            }
            $otp->save();

            return $fail;
        }

        // Single use: consume immediately and issue a short-lived reset token.
        $otp->consumed_at = now();
        $otp->save();

        $token = Str::random(64);
        DB::table('password_resets')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        return ['ok' => true, 'token' => $token, 'message' => 'Verification successful.'];
    }

    public static function checkResetToken(string $email, string $token): bool
    {
        $row = DB::table('password_resets')->where('email', mb_strtolower(trim($email)))->first();
        if (! $row || ! $row->token || ! $row->created_at) {
            return false;
        }
        $created = \Carbon\Carbon::parse($row->created_at);
        if ($created->lt(now()->subMinutes(self::RESET_TOKEN_TTL_MINUTES))) {
            return false;
        }

        return Hash::check($token, $row->token);
    }

    public static function consumeResetToken(string $email): void
    {
        DB::table('password_resets')->where('email', mb_strtolower(trim($email)))->delete();
    }

    /** Create a reset link (used by Super Admin initiated resets). */
    public static function issueResetToken(User $user): string
    {
        $email = mb_strtolower(trim($user->email));
        PasswordOtp::where('email', $email)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        $token = Str::random(64);
        DB::table('password_resets')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        return $token;
    }
}
