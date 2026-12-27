<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Display the change password page.
     */
    public function edit(): View
    {
        return view('auth.change-password');
    }

    /**
     * Update the authenticated user's password.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        // Other devices' sessions are now invalid; remove them (and this one's old ID) from storage.
        $request->user()->deleteSessions();
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('success', 'Your password has been updated.');
    }
}
