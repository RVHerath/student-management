<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PasswordChangeController extends Controller
{
    public function edit()
    {
        return view('auth.passwords.change');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        $destination = $user->hasAnyRole(['super-admin', 'admin'])
            ? 'dashboard'
            : ($user->hasAnyRole(['hod', 'lecturer']) ? 'staff.dashboard' : 'student.dashboard');

        return redirect()->route($destination)
            ->with('success', 'Password updated. Welcome to your portal.');
    }
}
