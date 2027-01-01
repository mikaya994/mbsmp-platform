<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;

/** Outgoing platform e-mail log (OTP codes, password and account notifications). Super Admin only. */
class MailLogController extends Controller
{
    public function index()
    {
        $emails = EmailLog::orderByDesc('id')->limit(60)->get();

        return view('superadmin.mail-log.index', compact('emails'));
    }
}
