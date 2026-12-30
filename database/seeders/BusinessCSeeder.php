<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Database\Seeder;

class BusinessCSeeder extends Seeder
{
    public function run()
    {
        $superAdmin = User::where('email', 'superadmin@mbsmp.test')->firstOrFail();

        $business = SubscriptionService::createBusiness([
            'name' => 'Lakeside Events & Catering',
            'email' => 'events@lakeside.test',
            'phone' => '+255755000333',
            'address' => 'Capripoint, Mwanza',
            'status' => 'active',
            'subscription_starts_at' => now()->subYear()->toDateString(),
            'subscription_expires_at' => now()->subDays(40)->toDateString(),
            'notes' => 'Sample expired tenant (seeded) to demonstrate automatic subscription expiry and data preservation.',
            'description' => 'Event planning and catering services.',
            'admin_name' => 'Zainab Omar',
            'admin_email' => 'admin@lakeside.test',
            'admin_username' => 'lakesideadmin',
            'admin_phone' => '+255755000300',
            'admin_password' => 'Admin@12345',
            'starter_roles' => true,
            'notify_admin' => false,
            'must_change_password' => false,
        ], $superAdmin);

        $business->branding->update([
            'primary_color' => '#7c3aed',
            'secondary_color' => '#1e1b4b',
            'welcome_message' => 'Events to remember, catering to delight',
            'description' => 'Wedding planning, corporate events and catering services in Mwanza.',
            'contact_email' => 'events@lakeside.test',
            'contact_phone' => '+255755000333',
            'published_at' => now(),
        ]);

        $cat = Category::create([
            'business_id' => $business->id, 'parent_id' => null, 'name' => 'Catering', 'slug' => 'catering-lakeside',
            'description' => 'Event catering packages.', 'icon' => 'bi-cup-hot', 'is_active' => true, 'is_visible' => true, 'sort_order' => 0,
        ]);
        Category::create([
            'business_id' => $business->id, 'parent_id' => $cat->id, 'name' => 'Wedding Catering', 'slug' => 'wedding-catering-lakeside',
            'is_active' => true, 'is_visible' => true, 'sort_order' => 0,
        ]);

        // Subscription is expired: ensure status reflects the expiry date.
        if ($business->status !== 'expired') {
            $business->update(['status' => 'expired']);
        }

        $business->forceFill(['is_demo' => true])->save();
        User::withoutGlobalScopes()->where('business_id', $business->id)->update(['is_demo' => true]);
    }
}
