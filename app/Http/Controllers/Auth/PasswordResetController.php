<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    // Display the forgot password form.
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    // Send the password reset link.
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = (string) $request->input('email');
        $status = Password::RESET_LINK_SENT;
        $user = User::where('email', $email)->where('status', 'active')->first();

        if ($user) {
            $broker = Password::broker();

            try {
                $status = $broker->sendResetLink(['email' => $email]);
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                $broker->getRepository()->delete($user);

                return back()->withErrors([
                    'email' => 'The reset email could not be sent. Please try again after the mail settings are corrected.',
                ])->onlyInput('email');
            }
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors([
                'email' => __($status),
            ]);
    }

    // Display the reset password form.
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.passwords.reset', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    // Update the password after token verification.
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'min:12',
                'confirmed',
            ],
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')
                ->with('status', __($status))
            : back()->withErrors([
                'email' => [__($status)],
            ]);
    }
}
