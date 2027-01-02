<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = User::where('business_id', $businessId)->where('role', User::ROLE_STAFF)->with('roles');
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%");
            });
        }
        $staff = $query->orderBy('name')->paginate(12)->withQueryString();
        $admins = User::where('business_id', $businessId)->where('role', User::ROLE_BUSINESS_ADMIN)->orderBy('name')->get();

        return view('business.staff.index', compact('staff', 'admins'));
    }

    public function create(Request $request)
    {
        $businessId = $request->user()->business_id;
        $roles = Role::where('business_id', $businessId)->orderBy('name')->get();
        $member = new User(['status' => 'active']);

        return view('business.staff.form', compact('roles', 'member'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $request->validate($this->rules($businessId, null));
        $member = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'],
            'phone' => $data['phone'] ?? null,
            'role' => User::ROLE_STAFF,
            'business_id' => $businessId,
            'status' => $data['status'] ?? 'active',
            'must_change_password' => $request->boolean('must_change_password'),
        ]);
        $member->setPlainPassword($data['password']);
        $member->save();
        $member->roles()->sync($this->validRoleIds($request, $businessId));

        ActivityLogger::log('staff.created', 'Staff account "' . $member->name . '" (' . $member->email . ') created', $member);
        NotificationService::notify($member, 'staff_account_created', 'Staff account created', 'Your staff account for ' . $request->user()->business->name . ' is ready.', [], route('admin.dashboard'), $businessId, ['internal', 'mail']);

        return redirect()->route('admin.staff.index')->with('success', 'Staff account created.');
    }

    public function edit(Request $request, User $staff)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $staff->business_id === (int) $businessId && $staff->role === User::ROLE_STAFF, 404);
        $roles = Role::where('business_id', $businessId)->orderBy('name')->get();
        $staff->load('roles');
        $member = $staff;

        return view('business.staff.form', compact('roles', 'member'));
    }

    public function update(Request $request, User $staff)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $staff->business_id === (int) $businessId && $staff->role === User::ROLE_STAFF, 404);
        $data = $request->validate($this->rules($businessId, $staff->id));

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? 'active',
        ];
        if (! empty($data['password'])) {
            $staff->setPlainPassword($data['password']);
            $updates['must_change_password'] = $request->boolean('must_change_password');
        }
        $staff->update($updates);
        $staff->roles()->sync($this->validRoleIds($request, $businessId));

        ActivityLogger::log('staff.updated', 'Staff account "' . $staff->name . '" updated', $staff);

        return redirect()->route('admin.staff.index')->with('success', 'Staff account updated.');
    }

    public function destroy(Request $request, User $staff)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $staff->business_id === (int) $businessId && $staff->role === User::ROLE_STAFF, 404);
        abort_if($staff->id === $request->user()->id, 403);

        $activeJobs = $staff->assignedJobs()->whereNotIn('status', ['completed', 'ready_for_delivery', 'delivered', 'cancelled', 'rejected'])->count();
        if ($activeJobs > 0) {
            return back()->withErrors(['staff' => $staff->name . ' still has ' . $activeJobs . ' active job(s). Reassign them before deleting the account.']);
        }
        $staff->update(['status' => 'inactive']);
        $staff->delete();
        ActivityLogger::log('staff.deleted', 'Staff account "' . $staff->name . '" deactivated and removed', $staff);

        return back()->with('success', 'Staff account deactivated.');
    }

    private function rules(int $businessId, ?int $ignoreId): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($ignoreId)->whereNull('deleted_at')],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($ignoreId)->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => [$ignoreId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'status' => ['nullable', 'in:active,inactive'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', Rule::exists('roles', 'id')->where('business_id', $businessId)],
        ];
    }

    private function validRoleIds(Request $request, int $businessId): array
    {
        $ids = array_map('intval', (array) $request->input('role_ids', []));

        return Role::where('business_id', $businessId)->whereIn('id', $ids)->pluck('id')->all();
    }
}
