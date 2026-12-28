<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyAccountEmail extends Notification
{
    public function __construct(private string $next = 'continue') {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $verificationUrl = URL::temporarySignedRoute(
            'email.verify',
            now()->addHour(),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
                'next' => $this->next,
            ]
        );

        return (new MailMessage)
            ->subject('Verify your StudentHub email address')
            ->greeting('Hello '.$notifiable->name)
            ->line('Please verify your email address to continue with your StudentHub account.')
            ->action('Verify email address', $verificationUrl)
            ->line('This verification link expires in one hour.');
    }
}
