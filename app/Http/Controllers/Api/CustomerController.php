<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\FormSubmission;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::where('business_id', $request->user()->business_id)->withCount('submissions');
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }
        $page = $query->latest()->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'email' => $c->email,
                'address' => $c->address,
                'requests_count' => (int) $c->submissions_count,
                'created_at' => $c->created_at ? $c->created_at->toIso8601String() : null,
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(Request $request, $id)
    {
        $customer = Customer::where('business_id', $request->user()->business_id)->find($id);
        if (! $customer) {
            abort(404, 'Customer not found.');
        }
        $submissions = FormSubmission::withoutGlobalScopes()->with('job')
            ->where('business_id', $request->user()->business_id)
            ->where('customer_id', $customer->id)
            ->latest()->limit(20)->get();

        return response()->json(['data' => [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'notes' => $customer->notes,
            'created_at' => $customer->created_at ? $customer->created_at->toIso8601String() : null,
            'requests' => $submissions->map(fn (FormSubmission $s) => RequestController::present($s))->values(),
        ]]);
    }
}
