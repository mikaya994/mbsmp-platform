<?php

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Business;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Form;
use App\Models\JobAssignment;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Database\Seeders\Support\SeedHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BusinessASeeder extends Seeder
{
    public function run()
    {
        $superAdmin = User::where('email', 'superadmin@mbsmp.test')->firstOrFail();

        $business = SubscriptionService::createBusiness([
            'name' => 'ApplicationConnect Center',
            'email' => 'info@applicationconnect.test',
            'phone' => '+255712345678',
            'address' => 'Samora Avenue, Dar es Salaam',
            'status' => 'active',
            'subscription_starts_at' => now()->subMonths(2)->toDateString(),
            'subscription_expires_at' => now()->addMonths(10)->toDateString(),
            'notes' => 'Sample tenant A (seeded).',
            'description' => 'One-stop center for printing, online government services, graphic design and web development.',
            'admin_name' => 'Amina Hassan',
            'admin_email' => 'admin@applicationconnect.test',
            'admin_username' => 'accadmin',
            'admin_phone' => '+255712345600',
            'admin_password' => 'Admin@12345',
            'starter_roles' => true,
            'notify_admin' => false,
            'must_change_password' => false,
        ], $superAdmin);

        $business->settings->update([
            'reference_prefix' => 'ACC',
            'payment_instructions' => "Lipa Namba: 5123456 — ApplicationConnect Center.\nUse your reference number (e.g. ACC-2026-00001) as the payment note, then wait for payment confirmation.",
        ]);

        $business->branding->update([
            'primary_color' => '#2563eb',
            'secondary_color' => '#0f172a',
            'background_color' => '#f8fafc',
            'font_family' => 'inter',
            'welcome_message' => 'Your one-stop center for printing, online services & digital solutions',
            'description' => 'Printing, online government services (HESLB, RITA, NIDA, TRA, BRELA), graphic design, software installation and web development — all under one roof.',
            'about_text' => "ApplicationConnect Center has served students, entrepreneurs and companies since 2019. We help you prepare and submit applications for HESLB, RITA, NIDA, TRA and BRELA, produce professional print work and designs, and build modern websites and systems.\n\nOur online portal lets you submit requests, upload documents and track progress with a unique reference number — no account required.",
            'contact_email' => 'info@applicationconnect.test',
            'contact_phone' => '+255712345678',
            'whatsapp_number' => '+255712345678',
            'address' => 'Samora Avenue, Dar es Salaam',
            'footer_text' => 'Open Monday–Saturday, 8:00–18:00. We also offer same-day services for printing and binding.',
            'social_links' => ['facebook' => 'https://facebook.com/applicationconnect', 'instagram' => 'https://instagram.com/applicationconnect', 'website' => 'https://applicationconnect.example'],
            'published_at' => now(),
        ]);

        $staffRole = Role::withoutGlobalScopes()->where('business_id', $business->id)->where('slug', 'staff')->firstOrFail();
        $seniorRole = Role::withoutGlobalScopes()->where('business_id', $business->id)->where('slug', 'senior-staff')->firstOrFail();

        $staff = new User([
            'name' => 'David Mushi', 'email' => 'staff@applicationconnect.test', 'username' => 'accstaff', 'phone' => '+255712345601',
            'role' => User::ROLE_STAFF, 'business_id' => $business->id, 'status' => 'active',
        ]);
        $staff->setPlainPassword('Staff@12345');
        $staff->save();
        $staff->roles()->sync([$staffRole->id]);

        $senior = new User([
            'name' => 'Grace Kimaro', 'email' => 'senior@applicationconnect.test', 'username' => 'accsenior', 'phone' => '+255712345602',
            'role' => User::ROLE_STAFF, 'business_id' => $business->id, 'status' => 'active',
        ]);
        $senior->setPlainPassword('Senior@12345');
        $senior->save();
        $senior->roles()->sync([$seniorRole->id]);

        // ---------------- Categories (sample data seeded into the database — nothing hardcoded in the app) ----------------
        $catDefs = [
            ['Stationery', 'bi-printer', 'Printing, photocopy, scanning, binding and lamination.', ['Printing', 'Photocopy', 'Scanning', 'Binding', 'Lamination']],
            ['Online Services', 'bi-globe2', 'Government and online application services.', ['HESLB', 'RITA', 'NIDA', 'TRA', 'BRELA']],
            ['Graphics', 'bi-palette', 'Design services for brands and events.', ['Logo Design', 'Poster Design', 'Photo Editing']],
            ['Digital Services', 'bi-laptop', 'Software and computer support.', ['Software Installation', 'Computer Troubleshooting']],
            ['Web Development', 'bi-code-slash', 'Websites and custom systems.', ['Website Development', 'System Development']],
        ];

        $cat = [];
        $sub = [];
        foreach ($catDefs as $ci => $def) {
            $cat[$def[0]] = Category::create([
                'business_id' => $business->id, 'parent_id' => null, 'name' => $def[0], 'slug' => strtolower(str_replace(' ', '-', $def[0])),
                'description' => $def[2], 'icon' => $def[1], 'is_active' => true, 'is_visible' => true, 'sort_order' => $ci,
            ]);
            foreach ($def[3] as $si => $subName) {
                $sub[$subName] = Category::create([
                    'business_id' => $business->id, 'parent_id' => $cat[$def[0]]->id, 'name' => $subName,
                    'slug' => strtolower(str_replace([' ', '/'], ['-', '-'], $def[0] . '-' . $subName)),
                    'is_active' => true, 'is_visible' => true, 'sort_order' => $si,
                ]);
            }
        }

        // ---------------- Services ----------------
        $services = [];
        $serviceDefs = [
            ['Document Printing', $sub['Printing'], 500, 'bi-printer', true, 'High-quality black & white and color printing for documents, assignments and reports.'],
            ['Photocopy & Scanning', $sub['Photocopy'], 300, 'bi-file-earmark-break', false, 'Fast photocopy and document scanning to PDF.'],
            ['Binding & Lamination', $sub['Binding'], 3000, 'bi-book', false, 'Spiral and thermal binding, lamination for certificates and IDs.'],
            ['HESLB Loan Application', $sub['HESLB'], 25000, 'bi-mortarboard', true, 'Complete HESLB loan application: account creation, form filling and submission.'],
            ['RITA Business Registration', $sub['RITA'], 40000, 'bi-briefcase', true, 'Business name and company registration through RITA.'],
            ['NIDA ID Services', $sub['NIDA'], 10000, 'bi-person-vcard', false, 'National ID application, replacement and verification support.'],
            ['TRA Tax Services', $sub['TRA'], 30000, 'bi-receipt', false, 'TIN registration, tax returns and EFD assistance.'],
            ['BRELA Company Search', $sub['BRELA'], 15000, 'bi-search', false, 'Company name search and BRELA compliance checks.'],
            ['Logo & Poster Design', $sub['Logo Design'], 150000, 'bi-brush', true, 'Custom logo and poster design with unlimited concepts until you are satisfied.'],
            ['Software Installation', $sub['Software Installation'], 15000, 'bi-windows', false, 'Operating system, office and antivirus installation and activation.'],
            ['Computer Troubleshooting', $sub['Computer Troubleshooting'], 20000, 'bi-tools', false, 'Diagnosis and repair of hardware and software issues.'],
            ['Website Development', $sub['Website Development'], 800000, 'bi-code-slash', true, 'Business websites and landing pages — responsive, fast and secure.'],
        ];
        foreach ($serviceDefs as $i => [$name, $category, $price, $icon, $featured, $desc]) {
            $services[$name] = \App\Models\Service::create([
                'business_id' => $business->id, 'category_id' => $category->id, 'name' => $name,
                'slug' => strtolower(str_replace([' ', '&'], ['-', 'and'], $name)),
                'description' => $desc, 'price' => $price, 'icon' => $icon, 'is_featured' => $featured, 'is_active' => true, 'sort_order' => $i,
            ]);
        }

        // ---------------- Forms ----------------
        $heslbForm = SeedHelper::makeForm($business, [
            'title' => 'HESLB Loan Application Request', 'category_id' => $cat['Online Services']->id,
            'service_id' => $services['HESLB Loan Application']->id, 'sort_order' => 0,
            'description' => 'Apply for HESLB loan application support. Fill in your details and upload the required documents.',
            'success_message' => 'Your HESLB application request has been received. Our team will review your documents and contact you for payment confirmation.',
        ], [
            'sections' => [
                ['title' => 'Applicant Details', 'description' => 'Tell us about your study and application.', 'fields' => [
                    ['type' => 'dropdown', 'label' => 'Application type', 'field_key' => 'application_type', 'is_required' => true, 'options' => [
                        ['label' => 'New Application', 'value' => 'New Application'], ['label' => 'Continuing Student', 'value' => 'Continuing Student'], ['label' => 'Change of Programme / Institution', 'value' => 'Change of Programme / Institution'],
                    ]],
                    ['type' => 'short_text', 'label' => 'HESLB registration / reference number', 'field_key' => 'heslb_number', 'placeholder' => 'e.g. 2026/AB1234', 'is_required' => true,
                        'logic' => ['action' => 'hide', 'match' => 'all', 'rules' => [['field_key' => 'application_type', 'operator' => 'equals', 'value' => 'New Application']]]],
                    ['type' => 'short_text', 'label' => 'Institution / University', 'field_key' => 'institution', 'placeholder' => 'e.g. University of Dar es Salaam', 'is_required' => true],
                    ['type' => 'short_text', 'label' => 'Course / Programme', 'field_key' => 'programme', 'placeholder' => 'e.g. Bachelor of Computer Science', 'is_required' => true],
                    ['type' => 'dropdown', 'label' => 'Year of study', 'field_key' => 'year_of_study', 'is_required' => true, 'options' => [['label' => 'First Year', 'value' => 'First Year'], ['label' => 'Second Year', 'value' => 'Second Year'], ['label' => 'Third Year', 'value' => 'Third Year'], ['label' => 'Fourth Year+', 'value' => 'Fourth Year+']]],
                    ['type' => 'number', 'label' => 'Amount requested (TSh)', 'field_key' => 'amount_requested', 'is_required' => true, 'settings' => ['min' => 1000, 'max' => 5000000]],
                ]],
                ['title' => 'Supporting Documents', 'description' => 'Upload clear PDF or image copies.', 'fields' => [
                    ['type' => 'file', 'label' => 'Birth certificate or NIDA copy', 'field_key' => 'birth_certificate', 'is_required' => true, 'settings' => ['allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_files' => 1, 'max_file_size' => 5120]],
                    ['type' => 'file', 'label' => 'Admission letter / student ID', 'field_key' => 'admission_letter', 'is_required' => false, 'settings' => ['allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_files' => 2]],
                    ['type' => 'long_text', 'label' => 'Additional notes (optional)', 'field_key' => 'notes', 'is_required' => false, 'settings' => ['rows' => 3, 'max_length' => 1000]],
                ]],
                ['title' => 'Declaration', 'fields' => [
                    ['type' => 'yes_no', 'label' => 'I confirm that all information provided is true and correct', 'field_key' => 'confirm_truth', 'is_required' => true],
                    ['type' => 'signature', 'label' => 'Applicant signature', 'field_key' => 'signature', 'is_required' => true],
                ]],
            ],
        ], 'published');

        $printingForm = SeedHelper::makeForm($business, [
            'title' => 'Printing / Photocopy Request', 'category_id' => $cat['Stationery']->id,
            'service_id' => $services['Document Printing']->id, 'sort_order' => 1,
            'description' => 'Upload your document, choose the service and quantity and we will have it ready for pickup.',
            'success_message' => 'Your printing request has been received. We will confirm the total cost and notify you when it is ready.',
        ], [
            'sections' => [[
                'title' => 'Print Job', 'fields' => [
                    ['type' => 'dropdown', 'label' => 'Service needed', 'field_key' => 'service_needed', 'is_required' => true, 'options' => [['label' => 'Printing', 'value' => 'Printing'], ['label' => 'Photocopy', 'value' => 'Photocopy'], ['label' => 'Scanning', 'value' => 'Scanning'], ['label' => 'Binding', 'value' => 'Binding'], ['label' => 'Lamination', 'value' => 'Lamination']]],
                    ['type' => 'number', 'label' => 'Number of pages / copies', 'field_key' => 'pages', 'is_required' => true, 'settings' => ['min' => 1, 'max' => 10000]],
                    ['type' => 'radio', 'label' => 'Color mode', 'field_key' => 'color_mode', 'is_required' => true, 'options' => [['label' => 'Black & White', 'value' => 'Black & White'], ['label' => 'Color', 'value' => 'Color']]],
                    ['type' => 'checkboxes', 'label' => 'Finishing options', 'field_key' => 'finishing', 'is_required' => false, 'settings' => ['min_selected' => 0, 'max_selected' => 3], 'options' => [['label' => 'Stapling', 'value' => 'Stapling'], ['label' => 'Binding', 'value' => 'Binding'], ['label' => 'Lamination', 'value' => 'Lamination']]],
                    ['type' => 'file', 'label' => 'Upload document to print', 'field_key' => 'document', 'is_required' => true, 'settings' => ['allowed_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], 'max_files' => 3, 'max_file_size' => 5120]],
                    ['type' => 'long_text', 'label' => 'Special instructions', 'field_key' => 'instructions', 'placeholder' => 'e.g. Print single sided, staple top-left…', 'is_required' => false, 'settings' => ['rows' => 2, 'max_length' => 500]],
                ],
            ]],
        ], 'published');

        $graphicsForm = SeedHelper::makeForm($business, [
            'title' => 'Graphic Design Request', 'category_id' => $cat['Graphics']->id,
            'service_id' => $services['Logo & Poster Design']->id, 'sort_order' => 2,
            'description' => 'Tell us about your brand and what you need designed.',
            'success_message' => 'Thanks! Your design brief is with our creative team. We will share concepts after the deposit is confirmed.',
        ], [
            'sections' => [
                ['title' => 'Design Brief', 'fields' => [
                    ['type' => 'checkboxes', 'label' => 'What do you need designed?', 'field_key' => 'design_types', 'is_required' => true, 'settings' => ['min_selected' => 1], 'options' => [['label' => 'Logo Design', 'value' => 'Logo Design'], ['label' => 'Poster Design', 'value' => 'Poster Design'], ['label' => 'Photo Editing', 'value' => 'Photo Editing'], ['label' => 'Social Media Pack', 'value' => 'Social Media Pack']]],
                    ['type' => 'short_text', 'label' => 'Brand / business name', 'field_key' => 'brand_name', 'placeholder' => 'Text to appear on the design', 'is_required' => true],
                    ['type' => 'dropdown', 'label' => 'Style preference', 'field_key' => 'style', 'is_required' => false, 'options' => [['label' => 'Modern', 'value' => 'Modern'], ['label' => 'Minimal', 'value' => 'Minimal'], ['label' => 'Bold & Colorful', 'value' => 'Bold & Colorful'], ['label' => 'Classic', 'value' => 'Classic']]],
                    ['type' => 'long_text', 'label' => 'Describe your idea / brief', 'field_key' => 'brief', 'is_required' => true, 'settings' => ['rows' => 4, 'min_length' => 20, 'max_length' => 2000]],
                    ['type' => 'image', 'label' => 'Reference image (optional)', 'field_key' => 'reference_image', 'is_required' => false, 'settings' => ['max_files' => 1, 'max_file_size' => 4096]],
                    ['type' => 'yes_no', 'label' => 'I agree to pay the 50% deposit to start design work', 'field_key' => 'deposit_agreement', 'is_required' => true],
                ]],
            ],
        ], 'published');

        SeedHelper::makeForm($business, [
            'title' => 'Website Development Inquiry', 'category_id' => $cat['Web Development']->id,
            'service_id' => $services['Website Development']->id, 'sort_order' => 3,
            'description' => 'Draft form — used to demonstrate unpublished forms.',
        ], [
            'sections' => [['title' => 'Project', 'fields' => [
                ['type' => 'short_text', 'label' => 'Business / organisation', 'field_key' => 'organisation', 'is_required' => true],
                ['type' => 'checkboxes', 'label' => 'Features needed', 'field_key' => 'features', 'is_required' => false, 'options' => [['label' => 'Online shop', 'value' => 'Online shop'], ['label' => 'Booking system', 'value' => 'Booking system'], ['label' => 'Blog / news', 'value' => 'Blog / news']]],
            ]]],
        ], 'draft');

        $services['HESLB Loan Application']->update(['form_id' => $heslbForm->id]);
        $services['Document Printing']->update(['form_id' => $printingForm->id]);
        $services['Logo & Poster Design']->update(['form_id' => $graphicsForm->id]);

        // ---------------- Sample customer requests & workflow ----------------
        $sub1 = SeedHelper::submit($heslbForm, $business, ['name' => 'Juma Mwita', 'phone' => '+255712345678', 'email' => 'juma.mwita@example.com'], [
            'application_type' => 'New Application',
            'institution' => 'University of Dar es Salaam',
            'programme' => 'Bachelor of Computer Science',
            'year_of_study' => 'First Year',
            'amount_requested' => 3000000,
            'notes' => 'Please help me submit before the deadline.',
            'confirm_truth' => 'yes',
            'signature' => SeedHelper::signatureDataUrl(),
        ]);
        $job1 = $sub1->job;
        $job1->update(['assigned_to' => $staff->id, 'priority' => 'high', 'due_date' => now()->addDays(2)->toDateString(), 'price' => 25000]);
        JobAssignment::create(['business_id' => $business->id, 'job_id' => $job1->id, 'user_id' => $staff->id, 'assigned_by' => $senior->id, 'note' => 'Urgent — deadline soon', 'created_at' => now()->subDays(3)]);
        PaymentService::changeStatus($job1, 'under_review', $senior, 'Assigned to ' . $staff->name);
        PaymentService::changeStatus($job1, 'accepted', $staff, 'Documents received and accepted');
        PaymentService::changeStatus($job1, 'awaiting_payment', $staff, 'Payment request sent to customer');
        $sub1->update(['status' => 'awaiting_payment']);
        PaymentService::record([
            'business_id' => $business->id, 'job_id' => $job1->id, 'amount_payable' => 25000, 'amount_paid' => 25000,
            'method' => 'mobile_money', 'transaction_ref' => 'MPESA-7712ABC', 'payment_date' => now()->subDays(2)->toDateString(), 'notes' => 'Full payment via M-Pesa',
        ], $staff, true);
        $job1->refresh();
        PaymentService::changeStatus($job1, 'in_progress', $staff, 'Application being prepared');
        $sub1->update(['status' => 'in_progress']);
        $fileContents = "%PDF-1.4\n% Sample completed document for " . $sub1->reference_no . "\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";
        SeedHelper::attachCompletedFile($sub1, $staff->id, 'HESLB-Application-Receipt.pdf', $fileContents);
        PaymentService::changeStatus($job1->fresh(), 'completed', $staff, 'Completed work uploaded');
        $sub1->update(['status' => 'completed']);
        $job1->fresh()->update(['delivery_authorized' => true, 'delivery_authorized_at' => now()->subDay(), 'delivery_message' => 'Your HESLB application has been submitted successfully. Collect your original documents at our office.']);
        PaymentService::changeStatus($job1->fresh(), 'ready_for_delivery', $senior, 'Delivery authorized');
        $sub1->update(['status' => 'ready_for_delivery']);

        $sub2 = SeedHelper::submit($printingForm, $business, ['name' => 'Neema Joseph', 'phone' => '+255713000111', 'email' => null], [
            'service_needed' => 'Printing', 'pages' => 40, 'color_mode' => 'Color', 'finishing' => ['Stapling', 'Binding'],
            'instructions' => 'Print single sided, staple top-left corner.',
        ]);
        $sub2->job->update(['price' => 12000]);
        PaymentService::record([
            'business_id' => $business->id, 'job_id' => $sub2->job->id, 'amount_payable' => 12000, 'amount_paid' => 12000,
            'method' => 'cash', 'payment_date' => now()->toDateString(), 'notes' => 'Received at counter (awaiting confirmation)',
        ], $staff, false);

        $sub3 = SeedHelper::submit($graphicsForm, $business, ['name' => 'Baraka John', 'phone' => '+255754000222', 'email' => 'baraka@barakafoods.example'], [
            'design_types' => ['Logo Design', 'Poster Design'], 'brand_name' => 'Baraka Foods', 'style' => 'Modern',
            'brief' => 'We need a warm, modern logo for a local food brand plus a launch poster for our new outlet.', 'deposit_agreement' => 'yes',
        ]);
        $job3 = $sub3->job;
        $job3->update(['assigned_to' => $senior->id, 'priority' => 'normal', 'price' => 150000, 'due_date' => now()->addDays(7)->toDateString()]);
        JobAssignment::create(['business_id' => $business->id, 'job_id' => $job3->id, 'user_id' => $senior->id, 'assigned_by' => $senior->id, 'note' => null, 'created_at' => now()->subDay()]);
        PaymentService::changeStatus($job3, 'accepted', $senior, 'Request accepted');
        PaymentService::changeStatus($job3, 'awaiting_payment', $senior, '50% deposit requested');
        $sub3->update(['status' => 'awaiting_payment']);
        PaymentService::record([
            'business_id' => $business->id, 'job_id' => $job3->id, 'amount_payable' => 150000, 'amount_paid' => 75000,
            'method' => 'bank_transfer', 'transaction_ref' => 'CRDB-88231', 'payment_date' => now()->toDateString(), 'notes' => '50% deposit',
        ], $senior, true);

        // ---------------- Expenses ----------------
        $expCats = [];
        foreach (['Rent', 'Utilities', 'Supplies', 'Transport'] as $name) {
            $expCats[$name] = ExpenseCategory::create(['business_id' => $business->id, 'name' => $name, 'is_active' => true]);
        }
        $expenseDefs = [
            ['Monthly shop rent', 'Rent', 300000, now()->startOfMonth()->addDays(1), 'bank_transfer'],
            ['Electricity & water', 'Utilities', 45000, now()->startOfMonth()->addDays(5), 'mobile_money'],
            ['Paper and toner restock', 'Supplies', 180000, now()->startOfMonth()->addDays(7), 'cash'],
            ['Delivery transport', 'Transport', 20000, now(), 'cash'],
            ['Previous month rent', 'Rent', 300000, now()->subMonth()->startOfMonth()->addDays(1), 'bank_transfer'],
            ['Previous month supplies', 'Supplies', 140000, now()->subMonth()->startOfMonth()->addDays(9), 'cash'],
        ];
        foreach ($expenseDefs as [$title, $catName, $amount, $date, $method]) {
            Expense::create([
                'business_id' => $business->id, 'expense_category_id' => $expCats[$catName]->id, 'title' => $title,
                'amount' => $amount, 'expense_date' => $date->toDateString(), 'payment_method' => $method, 'recorded_by' => $business->adminUsers()->first()->id,
            ]);
        }

        // Sample tenant used by the public demo environment (all demo accounts are flagged).
        $business->forceFill(['is_demo' => true])->save();
        User::withoutGlobalScopes()->where('business_id', $business->id)->update(['is_demo' => true]);
    }
}
