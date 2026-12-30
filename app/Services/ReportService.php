<?php

namespace App\Services;

use App\Models\Business;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public static function business(int $businessId, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $subBase = FormSubmission::withoutGlobalScopes()->where('form_submissions.business_id', $businessId);
        $jobBase = Job::withoutGlobalScopes()->where('jobs.business_id', $businessId);
        if ($from) {
            $subBase->whereDate('form_submissions.created_at', '>=', $from->toDateString());
            $jobBase->whereDate('jobs.created_at', '>=', $from->toDateString());
        }
        if ($to) {
            $subBase->whereDate('form_submissions.created_at', '<=', $to->toDateString());
            $jobBase->whereDate('jobs.created_at', '<=', $to->toDateString());
        }

        $statusCounts = (clone $subBase)->select('form_submissions.status', DB::raw('COUNT(*) as total'))->groupBy('form_submissions.status')->pluck('total', 'status')->all();

        $byCategory = (clone $subBase)
            ->leftJoin('forms', 'forms.id', '=', 'form_submissions.form_id')
            ->leftJoin('categories', 'categories.id', '=', 'forms.category_id')
            ->selectRaw("COALESCE(categories.name, 'General') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->all();

        $byService = (clone $subBase)
            ->leftJoin('forms', 'forms.id', '=', 'form_submissions.form_id')
            ->leftJoin('services', 'services.id', '=', 'forms.service_id')
            ->selectRaw("COALESCE(services.name, 'General') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->all();

        $completedStatuses = ['completed', 'ready_for_delivery', 'delivered'];
        $jobs = (clone $jobBase)->with('assignee:id,name')->get();
        $staff = [];
        foreach ($jobs as $job) {
            $name = $job->assignee ? $job->assignee->name : 'Unassigned';
            if (! isset($staff[$name])) {
                $staff[$name] = ['name' => $name, 'total' => 0, 'completed' => 0, 'in_progress' => 0, 'cancelled' => 0];
            }
            $staff[$name]['total']++;
            if (in_array($job->status, $completedStatuses, true)) {
                $staff[$name]['completed']++;
            } elseif (in_array($job->status, ['cancelled', 'rejected'], true)) {
                $staff[$name]['cancelled']++;
            } else {
                $staff[$name]['in_progress']++;
            }
        }

        $income = FinanceService::income($businessId, $from, $to);
        $expenses = FinanceService::expenses($businessId, $from, $to);

        $outstandingJobs = (clone $jobBase)->whereNotIn('status', ['cancelled', 'rejected'])->where('price', '>', 0)->get();
        $outstanding = 0.0;
        foreach ($outstandingJobs as $job) {
            $job->setRelation('payments', $job->payments()->get());
            $outstanding += $job->balanceDue();
        }

        $paymentStatuses = Payment::withoutGlobalScopes()->where('business_id', $businessId)
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to->toDateString()))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status')->all();

        return [
            'total_requests' => (clone $subBase)->count(),
            'status_counts' => $statusCounts,
            'pending_requests' => (int) (($statusCounts['pending_review'] ?? 0) + ($statusCounts['under_review'] ?? 0)),
            'completed_jobs' => (clone $jobBase)->whereIn('status', $completedStatuses)->count(),
            'cancelled_jobs' => (clone $jobBase)->whereIn('status', ['cancelled', 'rejected'])->count(),
            'by_category' => $byCategory,
            'by_service' => $byService,
            'staff_performance' => array_values($staff),
            'income' => round($income, 2),
            'expenses' => round($expenses, 2),
            'profit' => round($income - $expenses, 2),
            'outstanding' => round($outstanding, 2),
            'payment_statuses' => $paymentStatuses,
            'monthly' => FinanceService::monthlySeries($businessId, 12),
        ];
    }

    public static function platform(?Carbon $from = null, ?Carbon $to = null): array
    {
        // Demo Super Admins only ever see demo tenants in platform-wide statistics.
        $demoOnly = auth()->check() && auth()->user()->isDemo() && auth()->user()->isSuperAdmin();
        $biz = function () use ($demoOnly) {
            $q = Business::query();
            if ($demoOnly) {
                $q->where('is_demo', true);
            }

            return $q;
        };

        $statusCounts = $biz()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status')->all();

        // Driver-aware month bucket (MySQL/MariaDB vs SQLite on Docker deployments).
        $ymExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $registrations = $biz()
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to->toDateString()))
            ->selectRaw($ymExpr . " as ym, COUNT(*) as total")
            ->groupBy('ym')->orderBy('ym')->pluck('total', 'ym')->all();

        $usage = $biz()->withCount(['submissions', 'jobs', 'users'])->orderByDesc('submissions_count')->get();
        $expiringSoon = $biz()->where('status', 'active')
            ->whereNotNull('subscription_expires_at')
            ->whereDate('subscription_expires_at', '>=', now()->toDateString())
            ->whereDate('subscription_expires_at', '<=', now()->addDays(14)->toDateString())
            ->orderBy('subscription_expires_at')
            ->get();

        $demoBizIds = $demoOnly ? Business::where('is_demo', true)->pluck('id')->all() : null;

        return [
            'total' => array_sum($statusCounts),
            'active' => (int) ($statusCounts['active'] ?? 0),
            'expired' => (int) ($statusCounts['expired'] ?? 0),
            'suspended' => (int) ($statusCounts['suspended'] ?? 0),
            'new_registrations' => ($from || $to)
                ? $biz()->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from->toDateString()))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to->toDateString()))->count()
                : $biz()->whereDate('created_at', '>=', now()->startOfMonth()->toDateString())->count(),
            'registrations_by_month' => $registrations,
            'usage' => $usage,
            'expiring_soon' => $expiringSoon,
            'total_requests' => FormSubmission::withoutGlobalScopes()->when($demoBizIds !== null, fn ($q) => $q->whereIn('business_id', $demoBizIds))->count(),
            'total_jobs' => Job::withoutGlobalScopes()->when($demoBizIds !== null, fn ($q) => $q->whereIn('business_id', $demoBizIds))->count(),
            'total_users' => User::where('role', '!=', User::ROLE_SUPER_ADMIN)->when($demoOnly, fn ($q) => $q->where('is_demo', true))->count(),
        ];
    }
}
