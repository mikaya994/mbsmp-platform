<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSecurityService;
use App\Services\ActivityLogger;
use App\Services\OtpService;
use App\Services\SecurityMailer;
use App\Services\SubscriptionService;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
            'locale' => ['nullable', 'in:' . implode(',', Locale::codes())],
        ]);

        $login = trim($data['login']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $throttleKey = 'api|' . mb_strtolower($login) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = __('auth.throttle', ['seconds' => $seconds]);

            return response()->json(['message' => $message, 'errors' => ['login' => [$message]]], 429);
        }

        $user = User::where($field, $login)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            ActivityLogger::log('auth.login_failed', 'Failed API login attempt for ' . $login);

            return response()->json([
                'message' => __('auth.failed'),
                'errors' => ['login' => [__('auth.failed')]],
            ], 422);
        }
        if ($user->status !== 'active') {
            RateLimiter::hit($throttleKey, 60);
            $message = $user->blockedMessage() ?: 'Your account is not active.';
            ActivityLogger::log('auth.login_blocked', 'API sign-in refused for ' . $login . ' (account ' . $user->status . ')');

            return response()->json([
                'message' => $message,
                'code' => 'account_' . $user->status,
                'account_status' => $user->status,
                'errors' => ['login' => [$message]],
            ], 403);
        }
        RateLimiter::clear($throttleKey);
        $user->forceFill(['last_login_at' => now()])->save();

        if (! empty($data['locale']) && $data['locale'] !== $user->locale) {
            $user->forceFill(['locale' => $data['locale']])->save();
        }
        if ($user->business_id) {
            $business = $user->business;
            if ($business) {
                SubscriptionService::syncStatus($business, true);
                $business->refresh();
            }
        }

        // Keep a bounded number of device tokens per account.
        $stale = $user->tokens()->orderByDesc('id')->pluck('id')->slice(9)->values();
        if ($stale->isNotEmpty()) {
            $user->tokens()->whereIn('id', $stale)->delete();
        }

        $token = $user->createToken($data['device_name'] ?? 'android')->plainTextToken;
        ActivityLogger::log('auth.login', $user->name . ' signed in via mobile API as ' . $user->role, $user, ['channel' => 'api']);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => self::userPayload($user->fresh()),
            'meta' => MetaController::meta(),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['data' => self::userPayload($request->user()->fresh())]);
    }

    public function updateLocale(Request $request)
    {
        $data = $request->validate(['locale' => ['required', 'in:' . implode(',', Locale::codes())]]);
        $user = $request->user();
        $user->forceFill(['locale' => $data['locale']])->save();
        app()->setLocale($data['locale']);

        return response()->json(['message' => 'Language updated.', 'locale' => $data['locale'], 'data' => self::userPayload($user->fresh())]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'errors' => ['current_password' => ['The current password is incorrect.']],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        $currentId = $request->user()->currentAccessToken() ? $request->user()->currentAccessToken()->id : null;
        $user->revokeSessions(false, true);
        $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();
        AccountSecurityService::record($user, 'password_changed', $user->status, $user->status, 'Password changed via mobile API', $user);
        ActivityLogger::log('auth.password_changed', $user->name . ' changed password via mobile API', $user);
        SecurityMailer::passwordChanged($user);

        return response()->json(['message' => 'Password updated.', 'data' => self::userPayload($user->fresh())]);
    }

    /** Request a 6-digit password reset OTP by email (response never reveals whether the email exists). */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        OtpService::request($data['email'], $request->ip());

        return response()->json([
            'message' => 'If an account exists for that email address, we have sent a 6-digit verification code. It expires in 5 minutes.',
        ]);
    }

    /** Verify the OTP and receive a short-lived reset token for the final step. */
    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $result = OtpService::verify($data['email'], $data['otp']);
        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'],
                'errors' => ['otp' => [$result['message']]],
            ], 422);
        }

        return response()->json([
            'message' => 'Verification successful. Choose a new password.',
            'reset_token' => $result['token'],
            'email' => $data['email'],
        ]);
    }

    /** Complete the password reset with the token returned by verifyOtp (or an admin reset link token). */
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $email = mb_strtolower(trim($data['email']));
        if (! OtpService::checkResetToken($email, $data['token'])) {
            return response()->json([
                'message' => 'This password reset token is invalid or has expired. Please request a new code.',
                'errors' => ['token' => ['This password reset token is invalid or has expired.']],
            ], 422);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || $user->status === 'disabled') {
            return response()->json(['message' => 'This password reset token is invalid or has expired.'], 422);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();
        OtpService::consumeResetToken($email);
        $user->revokeSessions(true);
        AccountSecurityService::record($user, 'password_reset_completed', $user->status, $user->status, 'Password reset completed via mobile API', null);
        ActivityLogger::log('auth.password_reset', $user->name . ' reset their password via mobile API', $user, ['channel' => 'api']);
        SecurityMailer::passwordChanged($user, true);

        return response()->json(['message' => 'Your password has been reset. Sign in with your new password.']);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }
        ActivityLogger::log('auth.logout', $user->name . ' signed out of the mobile app', $user, ['channel' => 'api']);

        return response()->json(['message' => 'Signed out.']);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        ActivityLogger::log('auth.logout', $user->name . ' signed out from all devices (API)', $user, ['channel' => 'api']);

        return response()->json(['message' => 'Signed out from all devices.']);
    }

    /** Shared user payload: identity, tenant, effective permissions and app module flags. */
    public static function userPayload(User $user): array
    {
        $business = $user->business;
        $branding = $business ? $business->branding : null;

        $modules = [
            'requests' => $user->hasPermission('requests.view') || $user->hasPermission('jobs.view'),
            'process' => $user->hasPermission('requests.process') || $user->hasPermission('jobs.process'),
            'assign' => $user->hasPermission('jobs.assign'),
            'upload' => $user->hasPermission('files.upload'),
            'finance' => $user->hasPermission('finance.view'),
            'income_record' => $user->hasPermission('finance.income.record'),
            'expense_manage' => $user->hasPermission('finance.manage'),
            'customers' => $user->hasPermission('customers.view'),
            'super_admin' => $user->isSuperAdmin(),
        ];

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'role' => $user->role,
            'locale' => $user->locale,
            'must_change_password' => (bool) $user->must_change_password,
            'status' => $user->status,
            'is_demo' => $user->isDemo(),
            'business' => $business ? [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'status' => $business->status,
                'subscription_expires_at' => $business->subscription_expires_at ? $business->subscription_expires_at->toDateString() : null,
                'is_expired' => $business->isExpired(),
                'currency' => $business->settings ? $business->settings->currency : 'TSh',
                'branding' => $branding ? [
                    'primary_color' => $branding->primary_color,
                    'secondary_color' => $branding->secondary_color,
                    'logo_url' => $branding->logo ? asset($branding->logo) : null,
                ] : null,
            ] : null,
            'permissions' => $user->permissionSlugs(),
            'modules' => $modules,
        ];
    }
}
