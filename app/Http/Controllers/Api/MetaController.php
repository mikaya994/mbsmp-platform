<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\FormSubmission;
use App\Models\Job;
use App\Models\Service;
use App\Models\User;
use App\Support\Locale;
use App\Support\PaymentMethods;
use Illuminate\Http\Request;

class MetaController extends Controller
{
    /** Static reference data the mobile client needs for pickers and labels. */
    public static function meta(): array
    {
        return [
            'statuses' => self::pairs(FormSubmission::STATUSES),
            'priorities' => self::pairs(Job::PRIORITIES),
            'payment_statuses' => self::pairs(Job::PAYMENT_STATUSES),
            'payment_methods' => collect(PaymentMethods::LABELS)
                ->map(fn ($label, $key) => ['value' => $key, 'label' => PaymentMethods::label($key)])
                ->values()->all(),
            'locales' => collect(Locale::SUPPORTED)->map(fn ($label, $code) => ['value' => $code, 'label' => $label])->values()->all(),
            'app' => ['name' => config('app.name'), 'version' => '1.1.0'],
            'demo_mode' => \App\Services\DemoService::enabled(),
        ];
    }

    private static function pairs(array $map): array
    {
        $out = [];
        foreach ($map as $value => $label) {
            $out[] = ['value' => $value, 'label' => $label];
        }

        return $out;
    }

    public function index()
    {
        return response()->json(['data' => self::meta()]);
    }

    /** Tenant-scoped pickers: services, expense categories and active staff of the user's business. */
    public function lookups(Request $request)
    {
        $businessId = (int) $request->user()->business_id;

        $services = Service::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'name_sw', 'price'])
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->localized('name'),
                'price' => $s->price !== null ? (float) $s->price : null,
            ])->values();

        $categories = ExpenseCategory::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'name_sw'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->localized('name')])
            ->values();

        $staff = User::where('business_id', $businessId)
            ->whereIn('role', [User::ROLE_BUSINESS_ADMIN, User::ROLE_STAFF])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->role])
            ->values();

        return response()->json([
            'data' => [
                'services' => $services,
                'expense_categories' => $categories,
                'staff' => $staff,
                'payment_methods' => self::meta()['payment_methods'],
                'statuses' => self::meta()['statuses'],
                'priorities' => self::meta()['priorities'],
            ],
        ]);
    }
}
