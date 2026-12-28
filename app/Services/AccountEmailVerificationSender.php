<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountEmailVerificationSender
{
    public function send(User $user, string $next = 'continue'): bool
    {
        if (config('mail.default') === 'log') {
            return false;
        }

        try {
            $user->notify(new VerifyAccountEmail($next));

            return true;
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }
    }
}
