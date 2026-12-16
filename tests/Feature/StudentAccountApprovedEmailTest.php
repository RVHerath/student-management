<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\StudentAccountApproved;
use Tests\TestCase;

class StudentAccountApprovedEmailTest extends TestCase
{
    public function test_approval_email_uses_the_password_chosen_during_registration(): void
    {
        $user = User::factory()->make([
            'name' => 'Test Student',
        ]);

        $mail = (new StudentAccountApproved)->toMail($user);

        $html = view($mail->view['html'], $mail->viewData)->render();
        $text = view($mail->view['text'], $mail->viewData)->render();

        $this->assertStringContainsString('Test Student', $html);
        $this->assertStringContainsString(
            'password you selected during registration',
            $html
        );

        $this->assertStringContainsString(
            'password you selected during registration',
            $text
        );
        $this->assertStringNotContainsString(
            'temporary password',
            strtolower($html)
        );

        $this->assertStringNotContainsString(
            'temporary password',
            strtolower($text)
        );
        $this->assertStringContainsString(route('admin.login'), $html);
        $this->assertStringContainsString(route('admin.login'), $text);
    }
}
