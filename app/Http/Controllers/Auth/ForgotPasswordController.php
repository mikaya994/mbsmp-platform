<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    private const GENERIC_MESSAGE = 'If an account exists for that email address, we have sent a 6-digit verification code. It expires in 5 minutes.';

    public function showLinkRequestForm()
    {
        return view('auth.forgot');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);

        // Never reveal whether the email belongs to an account: the response is identical either way.
        OtpService::request($data['email'], $request->ip());

        return redirect()->route('password.verify.form', ['email' => $data['email']])
            ->with('success', self::GENERIC_MESSAGE);
    }

    public function showVerifyForm(Request $request)
    {
        $email = (string) $request->query('email', $request->session()->get('password_reset_email', ''));

        return view('auth.forgot-otp', ['email' => $email]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $result = OtpService::verify($data['email'], $data['otp']);

        if (! $result['ok']) {
            return back()->withInput($request->only('email'))
                ->withErrors(['otp' => $result['message']]);
        }

        return redirect()->route('password.reset', ['token' => $result['token'], 'email' => $data['email']])
            ->with('success', 'Verification successful. Choose a new password.');
    }

    public function resend(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        OtpService::request($data['email'], $request->ip());

        return redirect()->route('password.verify.form', ['email' => $data['email']])
            ->with('success', self::GENERIC_MESSAGE);
    }
}
