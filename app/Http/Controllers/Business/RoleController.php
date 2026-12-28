<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::where('business_id', $request->user()->business_id)
            ->withCount(['permissions', 'users'])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('business.roles.index', compact('roles'));
    }

    public function create()
    {
        $role = new Role();
        $groups = Permissions::GROUPS;
        $selected = [];

        return view('business.roles.form', compact('role', 'groups', 'selected'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId, null);

        $role = Role::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($businessId, $data['name']),
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);
        $this->syncPermissions($role, $data['permissions'] ?? []);
        ActivityLogger::log('role.created', 'Role "' . $role->name . '" created', $role);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function edit(Request $request, Role $role)
    {
        abort_unless((int) $role->business_id === (int) $request->user()->business_id, 404);
        $role->load('permissions');
        $groups = Permissions::GROUPS;
        $selected = $role->permissions->pluck('slug')->all();

        return view('business.roles.form', compact('role', 'groups', 'selected'));
    }

    public function update(Request $request, Role $role)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $role->business_id === (int) $businessId, 404);
        $data = $this->validated($request, $businessId, $role->id);

        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
        $this->syncPermissions($role, $data['permissions'] ?? []);
        ActivityLogger::log('role.updated', 'Role "' . $role->name . '" updated', $role);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Request $request, Role $role)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $role->business_id === (int) $businessId, 404);
        if ($role->is_system) {
            return back()->withErrors(['role' => 'Built-in roles cannot be deleted. You can edit their permissions instead.']);
        }
        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => 'This role is assigned to staff members. Reassign them before deleting it.']);
        }
        $role->delete();
        ActivityLogger::log('role.deleted', 'Role "' . $role->name . '" deleted');

        return back()->with('success', 'Role deleted.');
    }

    private function validated(Request $request, int $businessId, ?int $ignoreId): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::slugs())],
        ]);
    }

    private function syncPermissions(Role $role, array $slugs): void
    {
        $ids = Permission::whereIn('slug', $slugs)->pluck('id')->all();
        $role->permissions()->sync($ids);
    }

    private function uniqueSlug(int $businessId, string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        $i = 2;
        while (Role::where('business_id', $businessId)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
