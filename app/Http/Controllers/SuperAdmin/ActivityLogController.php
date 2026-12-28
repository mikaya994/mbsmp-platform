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
        $businesses = Business::orderBy('name')->get(['id', 'name']);
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('superadmin.logs.index', compact('logs', 'businesses', 'actions'));
    }
}
