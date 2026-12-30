<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = BusinessSubscription::with(['business', 'performer'])->latest('id');

        if ($request->user()->isDemo()) {
            $query->whereHas('business', fn ($b) => $b->where('is_demo', true));
        }

        if ($businessId = $request->query('business_id')) {
            $query->where('business_id', $businessId);
        }
        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        $subscriptions = $query->paginate(20)->withQueryString();
        $businesses = Business::when($request->user()->isDemo(), fn ($q) => $q->where('is_demo', true))->orderBy('name')->get(['id', 'name']);

        return view('superadmin.subscriptions.index', compact('subscriptions', 'businesses'));
    }
}
