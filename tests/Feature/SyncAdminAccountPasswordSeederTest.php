<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SyncAdminAccountPasswordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SyncAdminAccountPasswordSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_the_configured_admin_account_password(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'status' => 'active',
        ]);
        $user->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        config([
            'studenthub.admin_account.email' => 'admin@example.test',
            'studenthub.admin_account.password' => 'A-new-secure-test-password',
        ]);

        $this->seed(SyncAdminAccountPasswordSeeder::class);

        $this->assertTrue(Hash::check('A-new-secure-test-password', $user->fresh()->password));
    }

    public function test_it_refuses_to_change_a_super_admin_password(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $user = User::factory()->create([
            'email' => 'superadmin@example.test',
            'status' => 'active',
            'password' => 'original-password',
        ]);
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        config([
            'studenthub.admin_account.email' => 'superadmin@example.test',
            'studenthub.admin_account.password' => 'A-new-secure-test-password',
        ]);

        $this->expectException(RuntimeException::class);
        $this->seed(SyncAdminAccountPasswordSeeder::class);
    }
}
