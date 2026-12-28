<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Auth\Passwords\TokenRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_reset_a_forgotten_password_from_the_login_email_link(): void
    {
        Notification::fake();

        $role = new Role;
        $role->forceFill([
            'name' => 'Lecturer',
            'slug' => 'lecturer',
            'status' => 'active',
        ])->save();
        $user = User::factory()->create([
            'email' => 'lecturer@example.test',
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $user->roles()->attach($role->id);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $resetNotice = Notification::sent($user, ResetPassword::class)->first();

        $this->get(route('password.reset', [
            'token' => $resetNotice->token,
            'email' => $user->email,
        ]))->assertOk()
            ->assertSeeText('Reset Password');

        $newPassword = 'Lecturer-Updated-Password-123!';
        $this->post(route('password.update'), [
            'token' => $resetNotice->token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->post(route('admin.authenticate'), [
            'email' => $user->email,
            'password' => $newPassword,
        ])->assertRedirect(route('staff.dashboard'));
    }

    public function test_mail_transport_failure_returns_a_form_error_and_deletes_the_unsent_token(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $repository = \Mockery::mock(TokenRepositoryInterface::class);
        $broker = \Mockery::mock(PasswordBroker::class);

        $broker->shouldReceive('sendResetLink')
            ->once()
            ->with(['email' => $user->email])
            ->andThrow(new TransportException('SMTP authentication failed'));
        $broker->shouldReceive('getRepository')
            ->once()
            ->andReturn($repository);
        $repository->shouldReceive('delete')->once();
        Password::shouldReceive('broker')->once()->andReturn($broker);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_invalid_reset_link_redirects_to_request_form_with_actionable_message(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->get(route('password.reset', [
            'token' => 'not-a-valid-token',
            'email' => $user->email,
        ]))
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'This password reset link is invalid, expired, or already used. Request a new reset link.',
            ]);
    }
}
