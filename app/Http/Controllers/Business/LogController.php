<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest('id');
        if ($action = $request->query('action')) {
            $query->where('action', 'like', $action . '%');
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where('description', 'like', "%{$q}%");
        }
        $logs = $query->paginate(25)->withQueryString();
        $actions = ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('business.logs.index', compact('logs', 'actions'));
    }
}
