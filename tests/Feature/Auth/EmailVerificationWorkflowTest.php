<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_gets_verification_email_before_password_setup_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'array']);

        $user = User::factory()->unverified()->create([
            'status' => 'active',
            'must_change_password' => true,
        ]);

        $this->post(route('admin.authenticate'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        Notification::assertSentTo($user, VerifyAccountEmail::class);
        Notification::assertNotSentTo($user, ResetPassword::class);

        $verification = Notification::sent($user, VerifyAccountEmail::class)->first();
        $this->get($verification->toMail($user)->actionUrl)
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_sends_verification_first_then_a_distinct_reset_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'array']);

        $user = User::factory()->unverified()->create(['status' => 'active']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyAccountEmail::class);
        Notification::assertNotSentTo($user, ResetPassword::class);

        $verification = Notification::sent($user, VerifyAccountEmail::class)->first();
        $this->get($verification->toMail($user)->actionUrl)
            ->assertRedirect(route('admin.login'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_existing_unverified_session_is_gated_and_can_resend_verification(): void
    {
        Notification::fake();
        config(['mail.default' => 'array']);

        $user = User::factory()->unverified()->create(['status' => 'active']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('Verify your email address');

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyAccountEmail::class);
    }
}
