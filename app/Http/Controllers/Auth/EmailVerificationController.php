<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\StudentAccountApproved;
use App\Services\AccountEmailVerificationSender;
use App\Services\PasswordSetupLinkSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationController extends Controller
{
    public function __construct(
        private PasswordSetupLinkSender $passwordSetupLinkSender,
        private AccountEmailVerificationSender $verificationSender
    ) {}

    public function notice()
    {
        return view('auth.verify-email');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasVerifiedEmail(), 409, 'Your email address is already verified.');

        $sent = $this->verificationSender->send(
            $user,
            $user->must_change_password ? 'setup' : 'continue'
        );

        return back()->with(
            $sent ? 'status' : 'error',
            $sent
                ? 'A new email verification link has been sent.'
                : 'The verification email could not be sent. Please check the mail settings and try again.'
        );
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('admin.login')->with(
                'status',
                'Email address already verified. Sign in or request a new password reset email if needed.'
            );
        }

        $user->markEmailAsVerified();

        if ($request->query('next') === 'reset' || $user->must_change_password) {
            if (! $this->passwordSetupLinkSender->send($user)) {
                return redirect()->route('admin.login')->withErrors([
                    'email' => 'Your email is verified, but the password setup email could not be sent. Please request it again.',
                ]);
            }

            return redirect()->route('admin.login')->with(
                'status',
                'Email verified. A separate password setup/reset email has been sent.'
            );
        }

        if ($user->getAttribute('status') === 'active' && $user->hasAnyRole(['student'])) {
            try {
                $user->notify(new StudentAccountApproved);
            } catch (TransportExceptionInterface $exception) {
                report($exception);
            }
        }

        return redirect()->route('admin.login')->with(
            'status',
            'Email verified. You can now sign in with your password.'
        );
    }
}
