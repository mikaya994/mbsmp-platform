<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\AccountSecurityService;
use Illuminate\Http\Request;

/**
 * Super Admin user & account management. Plaintext passwords are never
 * exposed anywhere: only hashed passwords exist and the UI can only
 * trigger a secure email-based reset.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->user();
        $query = User::query()->with('business');

        if ($actor->isDemo()) {
            $query->where('is_demo', true);
        }

        if ($q = trim((string) $request->query('q'))) {
            $like = '%' . mb_strtolower($q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(role) LIKE ?', [$like])
                    ->orWhereHas('business', function ($b) use ($like) {
                        $b->withoutGlobalScopes()->whereRaw('LOWER(name) LIKE ?', [$like]);
                    });
            });
        }

        if ($status = $request->query('status')) {
            if (in_array($status, ['active', 'blocked', 'suspended', 'disabled'], true)) {
                $query->where('status', $status);
            }
        }

        if ($role = $request->query('role')) {
            if (in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF], true)) {
                $query->where('role', $role);
            }
        }

        if ($businessId = $request->query('business_id')) {
            $query->where('business_id', (int) $businessId);
        }

        $users = $query->orderByDesc('id')->paginate(20)->withQueryString();

        $businessQuery = \App\Models\Business::query()->orderBy('name');
        if ($actor->isDemo()) {
            $businessQuery->where('is_demo', true);
        }
        $businesses = $businessQuery->get(['id', 'name', 'is_demo']);

        $baseCount = User::query();
        if ($actor->isDemo()) {
            $baseCount->where('is_demo', true);
        }
        $statusCounts = [
            'all' => (clone $baseCount)->count(),
            'active' => (clone $baseCount)->where('status', 'active')->count(),
            'blocked' => (clone $baseCount)->where('status', 'blocked')->count(),
            'suspended' => (clone $baseCount)->where('status', 'suspended')->count(),
            'disabled' => (clone $baseCount)->where('status', 'disabled')->count(),
        ];

        return view('superadmin.users.index', compact('users', 'businesses', 'statusCounts'));
    }

    public function show(Request $request, User $user)
    {
        $actor = $request->user();
        if ($actor->isDemo() && ! $user->is_demo) {
            abort(404);
        }

        $user->load('business', 'roles');
        $history = $user->managementHistory()->with('actor')->limit(50)->get();
        $emailLogs = EmailLog::where('user_id', $user->id)->orderByDesc('id')->limit(20)->get();
        $activity = ActivityLog::where('user_id', $user->id)->orderByDesc('id')->limit(20)->get();
        $apiTokens = $user->tokens()->count();

        return view('superadmin.users.show', compact('user', 'history', 'emailLogs', 'activity', 'apiTokens'));
    }

    public function block(Request $request, User $user)
    {
        $this->guardTarget($request, $user);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'mode' => ['nullable', 'in:blocked,suspended'],
        ]);
        AccountSecurityService::block($user, $request->user(), $data['reason'], $data['mode'] ?? 'blocked');

        return back()->with('success', $user->name . ' has been ' . (($data['mode'] ?? 'blocked') === 'suspended' ? 'suspended' : 'blocked') . '. Active sessions were signed out.');
    }

    public function unblock(Request $request, User $user)
    {
        $this->guardTarget($request, $user);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        AccountSecurityService::unblock($user, $request->user(), $data['reason'] ?? null);

        return back()->with('success', $user->name . ' has been unblocked and can sign in again.');
    }

    public function disable(Request $request, User $user)
    {
        $this->guardTarget($request, $user);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Please confirm the deactivation before continuing.']);
        AccountSecurityService::disable($user, $request->user(), $data['reason']);

        return back()->with('success', $user->name . ' has been deactivated. Historical records were preserved.');
    }

    public function restore(Request $request, User $user)
    {
        $this->guardTarget($request, $user);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        AccountSecurityService::restore($user, $request->user(), $data['reason'] ?? null);

        return back()->with('success', $user->name . ' has been restored.');
    }

    public function sendReset(Request $request, User $user)
    {
        $this->guardTarget($request, $user);
        if ($user->status === 'disabled') {
            return back()->withErrors(['account' => 'Restore the account before sending a password reset.']);
        }
        $data = $request->validate(['require_change' => ['nullable', 'boolean']]);
        AccountSecurityService::initiatePasswordReset($user, $request->user(), $request->boolean('require_change'));

        return back()->with('success', 'A secure password reset link was emailed to ' . $user->email . '. The user must set a new password; existing sessions are revoked once they do.');
    }

    private function guardTarget(Request $request, User $user): void
    {
        $actor = $request->user();
        if ($actor->isDemo() && ! $user->is_demo) {
            abort(404);
        }
        if ($actor->isDemo() && $user->isSuperAdmin() && ! $user->is_demo) {
            abort(404);
        }
    }
}
