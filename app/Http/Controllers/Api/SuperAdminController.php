<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\Payment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SuperAdminController extends Controller
{
    public function businesses(Request $request)
    {
        $query = Business::withCount(['users', 'submissions', 'jobs']);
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
        $page = $query->latest()->paginate(15);
        $counts = [
            'all' => Business::count(),
            'active' => Business::where('status', 'active')->count(),
            'expired' => Business::where('status', 'expired')->count(),
            'suspended' => Business::where('status', 'suspended')->count(),
        ];

        return response()->json([
            'data' => collect($page->items())->map(fn (Business $b) => self::presentBusiness($b))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show($id)
    {
        $business = Business::with(['adminUsers:id,business_id,name,email,username,status', 'subscriptions' => fn ($q) => $q->limit(10)])
            ->find($id);
        if (! $business) {
            abort(404, 'Business not found.');
        }

        $business->loadCount(['users', 'submissions', 'jobs']);
        $recent = FormSubmission::withoutGlobalScopes()->with('job')->where('business_id', $business->id)->latest()->limit(5)->get();

        return response()->json(['data' => self::presentBusiness($business) + [
            'notes' => $business->notes,
            'address' => $business->address,
            'admins' => $business->adminUsers->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'username' => $u->username,
                'status' => $u->status,
            ])->values(),
            'payments_total' => (float) Payment::withoutGlobalScopes()->where('business_id', $business->id)->whereIn('status', ['paid', 'partially_paid'])->sum('amount_paid'),
            'recent_requests' => $recent->map(fn (FormSubmission $s) => RequestController::present($s))->values(),
            'subscriptions' => $business->subscriptions->map(fn ($s) => [
                'action' => $s->action,
                'starts_at' => $s->starts_at ? (string) $s->starts_at : null,
                'expires_at' => $s->expires_at ? (string) $s->expires_at : null,
                'note' => $s->note,
                'created_at' => $s->created_at ? $s->created_at->toIso8601String() : null,
            ])->values(),
        ]]);
    }

    public function activate(Request $request, $id)
    {
        $business = Business::findOrFail($id);
        SubscriptionService::activate($business, $request->user(), $request->input('note'));
        $fresh = $business->fresh();

        return response()->json([
            'message' => $fresh->status === 'active'
                ? 'Business activated.'
                : 'Business cannot be active while its subscription is expired. Extend the subscription first.',
            'data' => self::presentBusiness($fresh),
        ]);
    }

    public function suspend(Request $request, $id)
    {
        $business = Business::findOrFail($id);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        SubscriptionService::suspend($business, $request->user(), $data['note'] ?? null);

        return response()->json(['message' => 'Business suspended. Data has been preserved.', 'data' => self::presentBusiness($business->fresh())]);
    }

    public function extend(Request $request, $id)
    {
        $business = Business::findOrFail($id);
        $data = $request->validate([
            'days' => ['required_without:expires_at', 'nullable', 'integer', 'min:1', 'max:3650'],
            'expires_at' => ['required_without:days', 'nullable', 'date', 'after_or_equal:today'],
            'action' => ['nullable', 'in:extended,reactivated'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $data['action'] ?? 'extended';
        $current = $business->subscription_expires_at ? $business->subscription_expires_at->copy()->startOfDay() : null;
        if (! empty($data['expires_at'])) {
            $expiry = Carbon::parse($data['expires_at'])->startOfDay();
        } else {
            $base = $current && $current->gte(now()->startOfDay()) ? $current : now()->startOfDay();
            $expiry = $base->copy()->addDays((int) $data['days']);
        }
        if ($action === 'extended' && $current && $expiry->lte($current)) {
            throw ValidationException::withMessages([
                'expires_at' => 'The new expiry date must be after the current expiry (' . $current->format('M d, Y') . ').',
            ]);
        }

        $start = $business->subscription_starts_at ?: now()->toDateString();
        SubscriptionService::extend($business, $start, $expiry, $request->user(), $data['note'] ?? null, $action);
        ActivityLogger::log('business.extended', 'Subscription for "' . $business->name . '" extended to ' . $expiry->format('M d, Y') . ' via mobile API', $business, ['expires_at' => $expiry->toDateString()], $business->id);

        return response()->json([
            'message' => 'Subscription updated until ' . $expiry->format('M d, Y') . '.',
            'data' => self::presentBusiness($business->fresh()),
        ]);
    }

    public static function presentBusiness(Business $b): array
    {
        return [
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'email' => $b->email,
            'phone' => $b->phone,
            'status' => $b->status,
            'subscription_starts_at' => $b->subscription_starts_at ? $b->subscription_starts_at->toDateString() : null,
            'subscription_expires_at' => $b->subscription_expires_at ? $b->subscription_expires_at->toDateString() : null,
            'is_expired' => $b->isExpired(),
            'users_count' => isset($b->users_count) ? (int) $b->users_count : null,
            'requests_count' => isset($b->submissions_count) ? (int) $b->submissions_count : null,
            'jobs_count' => isset($b->jobs_count) ? (int) $b->jobs_count : null,
            'created_at' => $b->created_at ? $b->created_at->toIso8601String() : null,
        ];
    }
}
