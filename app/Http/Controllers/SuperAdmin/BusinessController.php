<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BusinessController extends Controller
{
    public function index(Request $request)
    {
        $query = Business::withCount(['users', 'submissions', 'jobs'])->with('settings');

        if ($request->user()->isDemo()) {
            $query->where('is_demo', true);
        }

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $businesses = $query->latest()->paginate(12)->withQueryString();

        return view('superadmin.businesses.index', compact('businesses'));
    }

    public function create()
    {
        return view('superadmin.businesses.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'subscription_starts_at' => ['required', 'date'],
            'subscription_expires_at' => ['required', 'date', 'after_or_equal:subscription_starts_at'],
            'status' => ['required', 'in:active,suspended'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'admin_username' => ['required', 'alpha_dash', 'max:60', 'unique:users,username'],
            'admin_phone' => ['nullable', 'string', 'max:40'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'must_change_password' => ['nullable', 'boolean'],
            'starter_roles' => ['nullable', 'boolean'],
            'notify_admin' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['must_change_password'] = $request->boolean('must_change_password');
        $data['starter_roles'] = $request->boolean('starter_roles', true);
        $data['notify_admin'] = $request->boolean('notify_admin', true);

        // Make sure the permission catalog exists before starter roles are created.
        if (Permission::count() === 0) {
            foreach (\App\Support\Permissions::GROUPS as $group => $permissions) {
                foreach ($permissions as $slug => $name) {
                    Permission::updateOrCreate(['slug' => $slug], ['name' => $name, 'group' => $group]);
                }
            }
        }

        $business = SubscriptionService::createBusiness($data, $request->user());
        if ($request->user()->isDemo()) {
            $business->forceFill(['is_demo' => true])->save();
        }
        $business->settings; // warm relation

        if ($data['status'] === 'suspended' && $business->status !== 'suspended') {
            SubscriptionService::suspend($business, $request->user(), 'Created as suspended');
        }

        return redirect()->route('superadmin.businesses.show', $business)
            ->with('success', 'Business "' . $business->name . '" registered successfully.');
    }

    public function show(Business $business)
    {
        $business->load(['settings', 'branding', 'adminUsers', 'subscriptions.performer']);
        $staffCount = User::where('business_id', $business->id)->where('role', User::ROLE_STAFF)->count();
        $submissionsCount = \App\Models\FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->count();
        $jobsCount = \App\Models\Job::withoutGlobalScopes()->where('business_id', $business->id)->count();
        $paymentsTotal = \App\Models\Payment::withoutGlobalScopes()->where('business_id', $business->id)->whereIn('status', ['paid', 'partially_paid'])->sum('amount_paid');
        $recentSubmissions = \App\Models\FormSubmission::withoutGlobalScopes()->where('business_id', $business->id)->latest()->limit(8)->get();
        $recentLogs = \App\Models\ActivityLog::withoutGlobalScopes()->with('user')->where('business_id', $business->id)->latest('id')->limit(10)->get();

        return view('superadmin.businesses.show', compact(
            'business', 'staffCount', 'submissionsCount', 'jobsCount', 'paymentsTotal', 'recentSubmissions', 'recentLogs'
        ));
    }

    public function edit(Business $business)
    {
        return view('superadmin.businesses.edit', compact('business'));
    }

    public function update(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $business->update($data);
        ActivityLogger::log('business.updated', 'Business profile updated for "' . $business->name . '"', $business, [], $business->id);

        return redirect()->route('superadmin.businesses.show', $business)->with('success', 'Business profile updated.');
    }

    public function activate(Request $request, Business $business)
    {
        SubscriptionService::activate($business, $request->user(), $request->input('note'));

        return back()->with('success', $business->fresh()->status === 'active'
            ? 'Business activated.'
            : 'Business cannot be active while its subscription is expired. Extend the subscription first.');
    }

    public function suspend(Request $request, Business $business)
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        SubscriptionService::suspend($business, $request->user(), $request->input('note'));

        return back()->with('success', 'Business suspended. Data has been preserved.');
    }

    public function extend(Request $request, Business $business)
    {
        $data = $request->validate([
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date', 'after_or_equal:today'],
            'action' => ['required', 'in:extended,reactivated'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $start = ! empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : ($business->subscription_starts_at ?: now());
        $expiry = Carbon::parse($data['expires_at']);
        if ($business->subscription_expires_at && $expiry->lte($business->subscription_expires_at) && $data['action'] === 'extended') {
            throw ValidationException::withMessages(['expires_at' => 'The new expiry date must be after the current expiry (' . $business->subscription_expires_at->format('M d, Y') . ').']);
        }

        SubscriptionService::extend($business, $start, $expiry, $request->user(), $data['note'] ?? null, $data['action']);

        return back()->with('success', 'Subscription updated until ' . $expiry->format('M d, Y') . '.');
    }

    public function storeAdmin(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'username' => ['required', 'alpha_dash', 'max:60', 'unique:users,username'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $admin = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'],
            'phone' => $data['phone'] ?? null,
            'role' => User::ROLE_BUSINESS_ADMIN,
            'business_id' => $business->id,
            'status' => 'active',
            'is_demo' => (bool) $business->is_demo,
            'must_change_password' => $request->boolean('must_change_password'),
        ]);
        $admin->setPlainPassword($data['password']);
        $admin->save();

        ActivityLogger::log('business_admin.created', 'Business Admin account ' . $admin->email . ' created for "' . $business->name . '"', $business, [], $business->id);
        NotificationService::notify($admin, 'admin_created', 'Business Admin account created', 'You have been added as a Business Admin for ' . $business->name . '.', [], route('admin.dashboard'), $business->id, ['internal', 'mail']);

        return back()->with('success', 'Business Admin account created.');
    }

    public function toggleAdmin(Request $request, Business $business, User $user)
    {
        abort_unless((int) $user->business_id === (int) $business->id && $user->role === User::ROLE_BUSINESS_ADMIN, 404);

        if ($user->status === 'active') {
            $activeAdmins = User::where('business_id', $business->id)->where('role', User::ROLE_BUSINESS_ADMIN)->where('status', 'active')->count();
            if ($activeAdmins <= 1) {
                return back()->withErrors(['admin' => 'A business must keep at least one active Business Admin.']);
            }
            $user->update(['status' => 'inactive']);
            $msg = 'Admin deactivated.';
        } else {
            $user->update(['status' => 'active']);
            $msg = 'Admin activated.';
        }

        ActivityLogger::log('business_admin.toggled', 'Admin ' . $user->email . ' status changed to ' . $user->status, $business, [], $business->id);

        return back()->with('success', $msg);
    }
}
