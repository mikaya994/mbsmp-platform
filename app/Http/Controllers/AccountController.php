<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'locale' => ['nullable', 'in:' . implode(',', \App\Support\Locale::codes())],
        ]);
        $user->update($data);
        if (! empty($data['locale'])) {
            app()->setLocale($data['locale']);
            if ($request->hasSession()) {
                $request->session()->put('locale', $data['locale']);
            }
            \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::make('locale', $data['locale'], 60 * 24 * 365));
        }
        ActivityLogger::log('account.updated', $user->name . ' updated their account profile', $user);

        return back()->with('success', __('app.account.profile_updated'));
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);
        $user->update([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ]);
        ActivityLogger::log('auth.password_changed', $user->name . ' changed their password', $user);

        return back()->with('success', 'Password changed.');
    }
}
