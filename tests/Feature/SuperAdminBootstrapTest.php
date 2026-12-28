<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_super_admin_without_demo_accounts(): void
    {
        config([
            'studenthub.initial_admin.email' => 'superadmin@example.test',
            'studenthub.initial_admin.name' => 'Super Administrator',
            'studenthub.initial_admin.password' => 'A-secure-local-test-password',
        ]);

        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'superadmin@example.test')->firstOrFail();

        $this->assertSame('active', $user->status);
        $this->assertTrue(Hash::check('A-secure-local-test-password', $user->password));
        $this->assertTrue($user->hasAnyRole(['super-admin']));
        $this->assertDatabaseMissing('users', ['email' => 'admin@studenthub.com']);
        $this->assertDatabaseMissing('users', ['email' => 'teacher@studenthub.com']);

        $this->post(route('admin.authenticate'), [
            'email' => 'superadmin@example.test',
            'password' => 'A-secure-local-test-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_form_disables_browser_credential_autofill(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('<form action="'.route('admin.authenticate').'"', false)
            ->assertSee('autocomplete="off"', false);
    }
}
