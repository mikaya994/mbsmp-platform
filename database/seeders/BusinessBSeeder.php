<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Category;
use App\Models\JobAssignment;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Database\Seeders\Support\SeedHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BusinessBSeeder extends Seeder
{
    public function run()
    {
        $superAdmin = User::where('email', 'superadmin@mbsmp.test')->firstOrFail();

        $business = SubscriptionService::createBusiness([
            'name' => 'AutoCare Garage & Car Hire',
            'email' => 'hello@autocare.test',
            'phone' => '+255762111222',
            'address' => 'Nyerere Road, Mwanza',
            'status' => 'active',
            'subscription_starts_at' => now()->subMonth()->toDateString(),
            'subscription_expires_at' => now()->addMonths(6)->toDateString(),
            'notes' => 'Sample tenant B (seeded) with completely different categories.',
            'description' => 'Car wash, computer diagnostics, repairs and car hire — book your vehicle service online.',
            'admin_name' => 'Peter Msaki',
            'admin_email' => 'admin@autocare.test',
            'admin_username' => 'autocareadmin',
            'admin_phone' => '+255762111200',
            'admin_password' => 'Admin@12345',
            'starter_roles' => true,
            'notify_admin' => false,
            'must_change_password' => false,
        ], $superAdmin);

        $business->settings->update([
            'reference_prefix' => 'ACG',
            'payment_instructions' => 'Pay via M-Pesa: 5678901 — AutoCare Garage. Use your reference number as the payment note.',
        ]);

        $business->branding->update([
            'primary_color' => '#dc2626',
            'secondary_color' => '#111827',
            'background_color' => '#fff7ed',
            'font_family' => 'rounded',
            'welcome_message' => 'Keep your car running like new — book a service online',
            'description' => 'Full car wash, engine diagnostics, repairs and affordable car hire. Book online and track your vehicle service with a reference number.',
            'about_text' => "AutoCare Garage & Car Hire is a trusted vehicle service center in Mwanza. Our certified mechanics handle everything from a quick car wash to full engine diagnostics and repairs, and we offer both self-drive and chauffeured car hire.\n\nBook online, upload photos of your vehicle issue if you like, and track the progress of your service.",
            'contact_email' => 'hello@autocare.test',
            'contact_phone' => '+255762111222',
            'whatsapp_number' => '+255762111222',
            'address' => 'Nyerere Road, Mwanza',
            'footer_text' => 'Open Monday–Sunday, 7:00–20:00. Free vehicle inspection with every booking.',
            'social_links' => ['facebook' => 'https://facebook.com/autocaregarage', 'instagram' => 'https://instagram.com/autocaregarage'],
            'published_at' => now(),
        ]);

        $staffRole = Role::withoutGlobalScopes()->where('business_id', $business->id)->where('slug', 'staff')->firstOrFail();
        $staff = new User([
            'name' => 'Rehema Said', 'email' => 'staff@autocare.test', 'username' => 'autocarestaff', 'phone' => '+255762111223',
            'role' => User::ROLE_STAFF, 'business_id' => $business->id, 'status' => 'active',
        ]);
        $staff->setPlainPassword('Staff@12345');
        $staff->save();
        $staff->roles()->sync([$staffRole->id]);
        $admin = $business->adminUsers()->first();

        $catDefs = [
            ['Car Wash', 'bi-droplet', 'Exterior wash, interior cleaning and full detailing.', ['Exterior Wash', 'Interior Detailing', 'Full Detailing']],
            ['Diagnostics', 'bi-cpu', 'Computer and electrical diagnostics.', ['Engine Scan', 'Electrical Check', 'Computer Diagnostics']],
            ['Repairs', 'bi-wrench-adjustable', 'Mechanical repairs and routine maintenance.', ['Brake Service', 'Oil Change', 'Tyre Service', 'Engine Repair']],
            ['Car Hire', 'bi-car-front', 'Affordable car hire with or without a driver.', ['Self Drive', 'With Driver', 'Airport Pickup']],
        ];

        $cat = [];
        $sub = [];
        foreach ($catDefs as $ci => $def) {
            $cat[$def[0]] = Category::create([
                'business_id' => $business->id, 'parent_id' => null, 'name' => $def[0], 'slug' => strtolower(str_replace(' ', '-', $def[0])) . '-acg',
                'description' => $def[2], 'icon' => $def[1], 'is_active' => true, 'is_visible' => true, 'sort_order' => $ci,
            ]);
            foreach ($def[3] as $si => $subName) {
                $sub[$subName] = Category::create([
                    'business_id' => $business->id, 'parent_id' => $cat[$def[0]]->id, 'name' => $subName,
                    'slug' => strtolower(str_replace(' ', '-', $def[0] . '-' . $subName)) . '-acg',
                    'is_active' => true, 'is_visible' => true, 'sort_order' => $si,
                ]);
            }
        }

        $services = [];
        $serviceDefs = [
            ['Full Car Wash', $sub['Exterior Wash'], 15000, 'bi-droplet', true, 'Exterior wash, vacuum, dashboard polish and tyre shine.'],
            ['Interior Detailing', $sub['Interior Detailing'], 35000, 'bi-stars', false, 'Deep interior cleaning and seat shampoo.'],
            ['Engine Diagnostics', $sub['Engine Scan'], 30000, 'bi-cpu', true, 'Computerised engine scan with a full fault report.'],
            ['Brake Service', $sub['Brake Service'], 60000, 'bi-disc', false, 'Brake pad inspection, replacement and fluid top-up.'],
            ['Oil Change', $sub['Oil Change'], 45000, 'bi-oil', false, 'Engine oil and filter change with a 20-point check.'],
            ['Car Hire — With Driver', $sub['With Driver'], 120000, 'bi-car-front', true, 'Daily car hire including an experienced driver and fuel policy explained on booking.'],
            ['Car Service Booking', $sub['Engine Repair'], 30000, 'bi-tools', false, 'General vehicle service booking and assessment.'],
        ];
        foreach ($serviceDefs as $i => [$name, $category, $price, $icon, $featured, $desc]) {
            $services[$name] = Service::create([
                'business_id' => $business->id, 'category_id' => $category->id, 'name' => $name,
                'slug' => strtolower(str_replace([' ', '—'], ['-', ''], $name)) . '-acg',
                'description' => $desc, 'price' => $price, 'icon' => $icon, 'is_featured' => $featured, 'is_active' => true, 'sort_order' => $i,
            ]);
        }

        $bookingForm = SeedHelper::makeForm($business, [
            'title' => 'Car Service Booking', 'category_id' => $cat['Repairs']->id,
            'service_id' => $services['Car Service Booking']->id, 'theme_color' => '#dc2626',
            'description' => 'Book a car wash, diagnostics, repair or car hire. Describe the issue and upload photos if helpful.',
            'success_message' => 'Your vehicle booking has been received. Our team will call you to confirm the service time.',
        ], [
            'sections' => [
                ['title' => 'Vehicle & Service', 'fields' => [
                    ['type' => 'dropdown', 'label' => 'Service type', 'field_key' => 'service_type', 'is_required' => true, 'options' => [['label' => 'Car Wash', 'value' => 'Car Wash'], ['label' => 'Diagnostics', 'value' => 'Diagnostics'], ['label' => 'Repair', 'value' => 'Repair'], ['label' => 'Car Hire', 'value' => 'Car Hire']]],
                    ['type' => 'short_text', 'label' => 'Vehicle make & model', 'field_key' => 'vehicle', 'placeholder' => 'e.g. Toyota IST 2008', 'is_required' => true],
                    ['type' => 'short_text', 'label' => 'Registration number', 'field_key' => 'registration', 'placeholder' => 'e.g. T 123 ABC', 'is_required' => true],
                    ['type' => 'date', 'label' => 'Preferred date', 'field_key' => 'preferred_date', 'is_required' => true],
                    ['type' => 'long_text', 'label' => 'Describe the issue', 'field_key' => 'issue_description', 'is_required' => true, 'settings' => ['rows' => 3],
                        'logic' => ['action' => 'show', 'match' => 'any', 'rules' => [['field_key' => 'service_type', 'operator' => 'equals', 'value' => 'Repair'], ['field_key' => 'service_type', 'operator' => 'equals', 'value' => 'Diagnostics']]]],
                    ['type' => 'image', 'label' => 'Upload vehicle photos (optional)', 'field_key' => 'photos', 'is_required' => false, 'settings' => ['max_files' => 3, 'max_file_size' => 4096]],
                    ['type' => 'yes_no', 'label' => 'I agree to the diagnostic fee if repairs are required', 'field_key' => 'terms', 'is_required' => true],
                ]],
            ],
        ], 'published');

        $services['Car Service Booking']->update(['form_id' => $bookingForm->id]);

        $submission = SeedHelper::submit($bookingForm, $business, ['name' => 'Salma Ally', 'phone' => '+255762111222', 'email' => 'salma.ally@example.com'], [
            'service_type' => 'Repair', 'vehicle' => 'Toyota IST 2008', 'registration' => 'T 123 ABC',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'issue_description' => 'Engine makes a knocking noise when accelerating and the check-engine light is on.',
            'terms' => 'yes',
        ]);
        $job = $submission->job;
        $job->update(['assigned_to' => $staff->id, 'priority' => 'normal', 'price' => 45000, 'due_date' => now()->addDays(3)->toDateString()]);
        JobAssignment::create(['business_id' => $business->id, 'job_id' => $job->id, 'user_id' => $staff->id, 'assigned_by' => $admin->id, 'note' => 'Inspect engine first', 'created_at' => now()]);
        PaymentService::changeStatus($job, 'under_review', $admin, 'Assigned to ' . $staff->name);
        PaymentService::changeStatus($job, 'accepted', $staff, 'Booking accepted — bring the vehicle on the preferred date');
        $submission->update(['status' => 'accepted']);

        $business->forceFill(['is_demo' => true])->save();
        User::withoutGlobalScopes()->where('business_id', $business->id)->update(['is_demo' => true]);
    }
}
