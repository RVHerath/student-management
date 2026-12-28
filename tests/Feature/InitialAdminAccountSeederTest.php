<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InitialAdminAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InitialAdminAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_active_admin_account_that_can_log_in(): void
    {
        config([
            'studenthub.admin_account.name' => 'Admin User',
            'studenthub.admin_account.email' => 'admin@example.test',
            'studenthub.admin_account.password' => 'A-secure-local-test-password',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(InitialAdminAccountSeeder::class);

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('active', $user->status);
        $this->assertTrue(Hash::check('A-secure-local-test-password', $user->password));
        $this->assertTrue($user->hasAnyRole(['admin']));
        $this->assertFalse($user->hasAnyRole(['super-admin']));

        $this->post(route('admin.authenticate'), [
            'email' => 'admin@example.test',
            'password' => 'A-secure-local-test-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
