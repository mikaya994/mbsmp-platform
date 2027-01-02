<?php

namespace Database\Seeders;

use App\Models\FormTemplate;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlatformSeeder extends Seeder
{
    public function run()
    {
        PlatformSetting::set('platform_name', 'MBSMP', 'general');
        PlatformSetting::set('platform_tagline', 'One platform. Many businesses.', 'general');
        PlatformSetting::set('default_currency', 'TSh', 'general');
        PlatformSetting::set('support_email', 'support@mbsmp.local', 'general');

        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@mbsmp.test'],
            [
                'name' => 'Platform Super Admin',
                'username' => 'superadmin',
                'phone' => '+255700000000',
                'password' => Hash::make('SuperAdmin@123'),
                'role' => User::ROLE_SUPER_ADMIN,
                'business_id' => null,
                'status' => 'active',
            ]
        );
        $superAdmin->setPlainPassword('SuperAdmin@123');
        $superAdmin->save();

        // Public demo Super Admin (demo accounts are flagged so demo-mode guards apply).
        $demoSuper = User::updateOrCreate(
            ['email' => 'demo.super@mbsmp.test'],
            [
                'name' => 'Demo Super Admin',
                'username' => 'demosuper',
                'phone' => '+255700000001',
                'password' => Hash::make('Demo@2026'),
                'role' => User::ROLE_SUPER_ADMIN,
                'business_id' => null,
                'status' => 'active',
                'is_demo' => true,
                'locale' => 'en',
            ]
        );
        $demoSuper->setPlainPassword('Demo@2026');
        $demoSuper->save();

        $templates = [
            [
                'name' => 'General Service Request',
                'description' => 'A simple request form with details, preferred date and an optional document upload.',
                'schema' => [
                    'title' => 'General Service Request', 'submit_label' => 'Submit Request',
                    'description' => 'Tell us what you need and upload any supporting documents.',
                    'appearance' => ['theme_color' => '#2563eb'],
                    'sections' => [[
                        'title' => 'Request Details', 'description' => 'Describe what you need help with.',
                        'fields' => [
                            ['type' => 'long_text', 'label' => 'Describe your request', 'field_key' => 'request_description', 'is_required' => true, 'settings' => ['rows' => 4]],
                            ['type' => 'dropdown', 'label' => 'Urgency', 'field_key' => 'urgency', 'is_required' => true, 'options' => [['label' => 'Normal', 'value' => 'Normal'], ['label' => 'Urgent', 'value' => 'Urgent'], ['label' => 'Not sure', 'value' => 'Not sure']]],
                            ['type' => 'date', 'label' => 'Preferred completion date', 'field_key' => 'preferred_date', 'is_required' => false],
                            ['type' => 'file', 'label' => 'Supporting document (optional)', 'field_key' => 'supporting_document', 'is_required' => false, 'settings' => ['max_files' => 2]],
                        ],
                    ], [
                        'title' => 'Confirmation', 'fields' => [
                            ['type' => 'yes_no', 'label' => 'I confirm the information above is correct', 'field_key' => 'confirm_information', 'is_required' => true],
                        ],
                    ]],
                ],
            ],
            [
                'name' => 'Document Application (with conditional logic)',
                'description' => 'Shows how conditional fields work: a certificate number appears only for certificate verification.',
                'schema' => [
                    'title' => 'Document Application', 'submit_label' => 'Submit Application',
                    'description' => 'Choose the application type and fill in the relevant details.',
                    'appearance' => ['theme_color' => '#0d9488'],
                    'sections' => [[
                        'title' => 'Application Details', 'fields' => [
                            ['type' => 'dropdown', 'label' => 'Application type', 'field_key' => 'application_type', 'is_required' => true, 'options' => [['label' => 'New Application', 'value' => 'New Application'], ['label' => 'Renewal', 'value' => 'Renewal'], ['label' => 'Certificate Verification', 'value' => 'Certificate Verification']]],
                            ['type' => 'short_text', 'label' => 'Certificate number to verify', 'field_key' => 'certificate_number', 'is_required' => true, 'logic' => ['action' => 'show', 'match' => 'all', 'rules' => [['field_key' => 'application_type', 'operator' => 'equals', 'value' => 'Certificate Verification']]]],
                            ['type' => 'long_text', 'label' => 'Application details / changes needed', 'field_key' => 'application_details', 'is_required' => true, 'settings' => ['rows' => 4], 'logic' => ['action' => 'hide', 'match' => 'all', 'rules' => [['field_key' => 'application_type', 'operator' => 'equals', 'value' => 'Certificate Verification']]]],
                            ['type' => 'file', 'label' => 'Upload supporting documents', 'field_key' => 'documents', 'is_required' => false, 'settings' => ['max_files' => 5, 'max_file_size' => 5120]],
                        ],
                    ], [
                        'title' => 'Declaration', 'fields' => [
                            ['type' => 'yes_no', 'label' => 'I declare the information provided is true', 'field_key' => 'declaration', 'is_required' => true],
                            ['type' => 'signature', 'label' => 'Signature', 'field_key' => 'signature', 'is_required' => true],
                        ],
                    ]],
                ],
            ],
            [
                'name' => 'Booking / Appointment Request',
                'description' => 'Book a date and time with a quantity and optional notes.',
                'schema' => [
                    'title' => 'Booking / Appointment Request', 'submit_label' => 'Book Now',
                    'description' => 'Choose when you would like to be served.',
                    'appearance' => ['theme_color' => '#7c3aed'],
                    'sections' => [[
                        'title' => 'Booking Details', 'fields' => [
                            ['type' => 'date', 'label' => 'Preferred date', 'field_key' => 'preferred_date', 'is_required' => true],
                            ['type' => 'time', 'label' => 'Preferred time', 'field_key' => 'preferred_time', 'is_required' => true],
                            ['type' => 'number', 'label' => 'Quantity / number of people', 'field_key' => 'quantity', 'is_required' => true, 'settings' => ['min' => 1, 'max' => 100]],
                            ['type' => 'long_text', 'label' => 'Additional notes', 'field_key' => 'notes', 'is_required' => false, 'settings' => ['rows' => 3]],
                        ],
                    ]],
                ],
            ],
        ];

        foreach ($templates as $tpl) {
            FormTemplate::withoutGlobalScopes()->updateOrCreate(
                ['business_id' => null, 'name' => $tpl['name'], 'is_global' => true],
                ['description' => $tpl['description'], 'schema' => $tpl['schema']]
            );
        }
    }
}
