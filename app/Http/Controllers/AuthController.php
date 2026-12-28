<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountEmailVerificationSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private AccountEmailVerificationSender $verificationSender) {}

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route($this->dashboardRouteFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $key = Str::lower(trim($credentials['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        // Only active accounts are allowed to authenticate.
        $credentials['status'] = 'active';

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            $user = Auth::user();
            if (! $user->hasVerifiedEmail()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $sent = $this->verificationSender->send($user);

                return back()->withErrors([
                    'email' => $sent
                        ? 'Please verify your email address using the verification link we sent before signing in.'
                        : 'Your email address is not verified, and the verification email could not be sent. Please check the mail settings and try again.',
                ])->onlyInput('email');
            }

            if ($user->must_change_password) {
                return redirect()->route('password.change');
            }

            $destination = $this->dashboardRouteFor($user);

            // Always start at the authenticated user's role-specific portal.
            // This avoids stale intended URLs sending users into another role's area.
            return redirect()->route($destination);
        }

        RateLimiter::hit($key, 900);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->withHeaders([
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function dashboardRouteFor(User $user): string
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return 'dashboard';
        }

        if ($user->hasAnyRole(['hod', 'lecturer'])) {
            return 'staff.dashboard';
        }

        return 'student.dashboard';
    }
}
