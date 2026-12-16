<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordSetupLinkSender
{
    public function send(User $user): bool
    {
        if (config('mail.default') === 'log') {
            return false;
        }

        $broker = Password::broker();

        try {
            return $broker->sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $broker->getRepository()->delete($user);

            return false;
        }
    }
}
