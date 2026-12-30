<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Business;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with(['user', 'business'])->latest('id');
        if ($request->user()->isDemo()) {
            $demoBizIds = Business::where('is_demo', true)->pluck('id')->all();
            $query->where(function ($w) use ($demoBizIds) {
                $w->whereIn('business_id', $demoBizIds)
                    ->orWhere(function ($s) {
                        $s->whereNull('business_id')->whereHas('user', fn ($u) => $u->where('is_demo', true));
                    });
            });
        }
        if ($action = $request->query('action')) {
            $query->where('action', 'like', $action . '%');
        }
        if ($businessId = $request->query('business_id')) {
            $query->where('business_id', $businessId);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where('description', 'like', "%{$q}%");
        }
        $logs = $query->paginate(25)->withQueryString();
        $businesses = Business::when($request->user()->isDemo(), fn ($q) => $q->where('is_demo', true))->orderBy('name')->get(['id', 'name']);
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('superadmin.logs.index', compact('logs', 'businesses', 'actions'));
    }
}
