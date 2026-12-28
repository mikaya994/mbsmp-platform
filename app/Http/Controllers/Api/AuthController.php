<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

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

        $user = User::where($field, $login)->where('status', 'active')->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            ActivityLogger::log('auth.login_failed', 'Failed API login attempt for ' . $login);

            return response()->json([
                'message' => __('auth.failed'),
                'errors' => ['login' => [__('auth.failed')]],
            ], 422);
        }
        RateLimiter::clear($throttleKey);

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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
        $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();
        ActivityLogger::log('auth.password_changed', $user->name . ' changed password via mobile API', $user);

        return response()->json(['message' => 'Password updated.', 'data' => self::userPayload($user->fresh())]);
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
