<?php

namespace Tests\Concerns;

use App\Models\Business;
use App\Models\Category;
use App\Models\Form;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\FormEngine;
use App\Services\SubscriptionService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait CreatesTenants
{
    protected function ensurePermissions(): void
    {
        if (Permission::count() === 0) {
            $this->seed(PermissionSeeder::class);
        }
    }

    protected function makeSuperAdmin(): User
    {
        return User::create([
            'name' => 'Test Super', 'email' => 'super-' . Str::random(6) . '@test.local', 'username' => 'super' . Str::random(6),
            'password' => Hash::make('SuperAdmin@123'), 'role' => User::ROLE_SUPER_ADMIN, 'status' => 'active',
        ]);
    }

    /** @return array{0: Business, 1: User} */
    protected function makeBusiness(string $name = 'Test Business', array $overrides = [], array $adminOverrides = []): array
    {
        $this->ensurePermissions();
        $super = User::where('role', User::ROLE_SUPER_ADMIN)->first() ?: $this->makeSuperAdmin();
        $slug = Str::slug($name);

        $business = SubscriptionService::createBusiness(array_merge([
            'name' => $name,
            'email' => 'info@' . $slug . '.test',
            'phone' => '+255700000001',
            'address' => 'Test Street',
            'status' => 'active',
            'subscription_starts_at' => now()->subMonth()->toDateString(),
            'subscription_expires_at' => now()->addMonth()->toDateString(),
            'admin_name' => 'Admin ' . $name,
            'admin_email' => 'admin@' . $slug . '.test',
            'admin_username' => 'admin' . Str::random(5),
            'admin_password' => 'Admin@12345',
            'starter_roles' => true,
            'notify_admin' => false,
            'must_change_password' => false,
        ], $overrides), $super);

        $business->settings->update(['reference_prefix' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3)) ?: 'TST']);

        $admin = $business->adminUsers()->first();

        if (! empty($adminOverrides)) {
            $admin->update($adminOverrides);
        }

        return [$business->fresh(), $admin];
    }

    protected function makeStaff(Business $business, array $permissionSlugs = [], array $overrides = []): User
    {
        $this->ensurePermissions();
        $role = null;
        if ($permissionSlugs) {
            $role = Role::withoutGlobalScopes()->create([
                'business_id' => $business->id, 'name' => 'Role ' . Str::random(4), 'slug' => 'role-' . Str::lower(Str::random(6)), 'is_system' => false,
            ]);
            $role->permissions()->sync(Permission::whereIn('slug', $permissionSlugs)->pluck('id')->all());
        }
        $staff = User::create(array_merge([
            'name' => 'Staff ' . Str::random(4), 'email' => 'staff-' . Str::random(6) . '@test.local', 'username' => 'staff' . Str::random(6),
            'password' => Hash::make('Staff@12345'), 'role' => User::ROLE_STAFF, 'business_id' => $business->id, 'status' => 'active',
        ], $overrides));
        if ($role) {
            $staff->roles()->sync([$role->id]);
        }

        return $staff->fresh();
    }

    protected function makeCategory(Business $business, string $name, ?Category $parent = null): Category
    {
        return Category::create([
            'business_id' => $business->id, 'parent_id' => $parent ? $parent->id : null, 'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'is_active' => true, 'is_visible' => true, 'sort_order' => 0,
        ]);
    }

    protected function makeForm(Business $business, array $schema, bool $publish = true, array $extra = []): Form
    {
        $form = Form::create(array_merge([
            'business_id' => $business->id,
            'title' => 'Test Form ' . Str::random(4),
            'slug' => 'form-' . Str::lower(Str::random(6)),
            'description' => 'A test form',
            'status' => $publish ? 'published' : 'draft',
            'submit_label' => 'Submit Request',
            'appearance' => ['theme_color' => '#2563eb'],
        ], $extra));
        FormEngine::syncSchema($form, $schema);

        return $form->fresh();
    }

    protected function basicSchema(): array
    {
        return [
            'sections' => [[
                'title' => 'Details',
                'fields' => [
                    ['type' => 'dropdown', 'label' => 'Request type', 'field_key' => 'request_type', 'is_required' => true, 'options' => [
                        ['label' => 'New', 'value' => 'New'], ['label' => 'Verification', 'value' => 'Verification'],
                    ]],
                    ['type' => 'short_text', 'label' => 'Certificate number', 'field_key' => 'certificate_number', 'is_required' => true,
                        'logic' => ['action' => 'show', 'match' => 'all', 'rules' => [['field_key' => 'request_type', 'operator' => 'equals', 'value' => 'Verification']]],
                    ],
                    ['type' => 'long_text', 'label' => 'Notes', 'field_key' => 'notes', 'is_required' => false],
                ],
            ]],
        ];
    }
}
