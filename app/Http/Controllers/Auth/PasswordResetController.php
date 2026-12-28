<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountEmailVerificationSender;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function __construct(private AccountEmailVerificationSender $verificationSender) {}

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
            if (! $user->hasVerifiedEmail()) {
                if (! $this->verificationSender->send($user, 'reset')) {
                    return back()->withErrors([
                        'email' => 'The verification email could not be sent. Please try again after the mail settings are corrected.',
                    ])->onlyInput('email');
                }

                return back()->with(
                    'status',
                    'A verification email has been sent. Verify your address to receive a separate password reset email.'
                );
            }

            $broker = Password::broker();

            try {
                $status = $broker->sendResetLink(['email' => $email]);
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                if ($broker instanceof PasswordBroker) {
                    $broker->getRepository()->delete($user);
                }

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
        $email = (string) $request->query('email', '');
        $user = User::where('email', $email)
            ->where('status', 'active')
            ->first();
        $broker = Password::broker();

        if (! $user || ! $broker instanceof PasswordBroker || ! $broker->tokenExists($user, $token)) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'This password reset link is invalid, expired, or already used. Request a new reset link.',
            ]);
        }

        return view('auth.passwords.reset', [
            'token' => $token,
            'email' => $email,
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
