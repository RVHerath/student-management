<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentAccountApproved extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your StudentHub account is approved')
            ->view([
                'html' => 'emails.student-account-approved',
                'text' => 'emails.student-account-approved-text',
            ], [
                'user' => $notifiable,
                'loginUrl' => route('admin.login'),
            ]);
    }
}
