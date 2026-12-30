<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\DemoService;
use Illuminate\Http\Request;

class DemoController extends Controller
{
    public function index(Request $request)
    {
        $demoBusinesses = Business::withCount(['users', 'services', 'submissions'])
            ->where('is_demo', true)->orderBy('name')->get();
        $demoUsers = User::where('is_demo', true)->orderBy('role')->orderBy('name')->get();
        $demoRequests = FormSubmission::withoutGlobalScopes()->whereIn('business_id', $demoBusinesses->pluck('id'))->count();
        $accounts = DemoService::accounts();
        $demoEnabled = DemoService::enabled();

        return view('superadmin.demo.index', compact('demoBusinesses', 'demoUsers', 'demoRequests', 'accounts', 'demoEnabled'));
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'confirm' => ['required', 'in:RESET'],
        ], ['confirm.in' => 'Type RESET to confirm restoring the demo data.']);

        $stats = DemoService::reset($request->user());

        return redirect()->route('superadmin.demo.index')->with(
            'success',
            'Demo data restored: ' . $stats['businesses'] . ' demo businesses, ' . $stats['users'] . ' demo users, ' . $stats['submissions'] . ' customer requests.'
        );
    }
}
