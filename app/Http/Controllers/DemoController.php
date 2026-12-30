<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\EmailLog;
use App\Services\ActivityLogger;
use App\Services\DemoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Public demo landing page, one-click demo logins and the demo email inbox (OTP testing). */
class DemoController extends Controller
{
    public function index()
    {
        $this->ensureEnabled();
        $accounts = DemoService::accounts();
        $businesses = Business::withCount(['categories', 'services', 'submissions'])
            ->where('is_demo', true)->orderBy('name')->get();

        return view('demo.index', compact('accounts', 'businesses'));
    }

    public function login(Request $request, string $role)
    {
        $this->ensureEnabled();
        $user = DemoService::demoUser($role);
        if (! $user) {
            abort(404, 'Demo account not available. Run "Reset Demo Data" from the Super Admin demo page.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('session_issued_at', now()->timestamp);
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLogger::log('auth.demo_login', $user->name . ' signed in via public demo quick login', $user);

        return redirect()->route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'admin.dashboard');
    }

    public function inbox()
    {
        $this->ensureEnabled();
        $emails = EmailLog::orderByDesc('id')->limit(40)->get();

        return view('demo.inbox', compact('emails'));
    }

    private function ensureEnabled(): void
    {
        if (! DemoService::enabled()) {
            abort(404);
        }
    }
}
