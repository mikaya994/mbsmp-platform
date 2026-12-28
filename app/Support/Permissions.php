<?php

namespace App\Support;

class Permissions
{
    public const GROUPS = [
        'Requests & Jobs' => [
            'requests.view' => 'View customer requests',
            'requests.process' => 'Review, accept/reject and update request status',
            'jobs.view' => 'View assigned jobs',
            'jobs.view_all' => 'View all jobs in the business',
            'jobs.process' => 'Process jobs, add notes and update progress',
            'jobs.assign' => 'Assign and reassign jobs to staff',
            'files.upload' => 'Upload completed work files',
        ],
        'Customers' => [
            'customers.view' => 'View customers',
            'customers.manage' => 'Edit customer details',
        ],
        'Finance' => [
            'payments.view' => 'View payments',
            'payments.record' => 'Record payments',
            'payments.confirm' => 'Confirm payments',
            'finance.view' => 'View financial summaries, cashbook and profit/loss',
            'finance.income.record' => 'Record daily service income',
            'finance.income.manage' => 'Edit income transactions',
            'finance.manage' => 'Manage expenses, stock purchases and expense categories',
            'finance.approve' => 'Approve, reverse or void financial transactions',
            'finance.reports.view' => 'View and export financial reports',
            'reports.view' => 'View and export operational reports',
        ],
        'Configuration' => [
            'categories.manage' => 'Manage categories and subcategories',
            'services.manage' => 'Manage services',
            'forms.manage' => 'Manage dynamic forms and templates',
            'staff.manage' => 'Manage staff accounts',
            'roles.manage' => 'Manage roles and permissions',
            'settings.manage' => 'Manage business settings',
            'branding.manage' => 'Customize and publish branding',
            'logs.view' => 'View business activity logs',
        ],
    ];

    /** @return array<int, string> */
    public static function slugs(): array
    {
        $slugs = [];
        foreach (self::GROUPS as $permissions) {
            foreach (array_keys($permissions) as $slug) {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    public static function label(string $slug): string
    {
        foreach (self::GROUPS as $permissions) {
            if (isset($permissions[$slug])) {
                return $permissions[$slug];
            }
        }

        return ucwords(str_replace(['.', '_'], ' ', $slug));
    }
}
