<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SyncSuperAdminPasswordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SyncSuperAdminPasswordSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_only_the_configured_super_admin_password(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $user = User::factory()->create([
            'email' => 'superadmin@example.test',
            'status' => 'active',
        ]);
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        config([
            'studenthub.initial_admin.email' => 'superadmin@example.test',
            'studenthub.initial_admin.password' => 'A-new-secure-test-password',
        ]);

        $this->seed(SyncSuperAdminPasswordSeeder::class);

        $this->assertTrue(Hash::check('A-new-secure-test-password', $user->fresh()->password));
    }

    public function test_it_refuses_to_change_an_account_without_the_super_admin_role(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'status' => 'active',
            'password' => 'original-password',
        ]);
        $user->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        config([
            'studenthub.initial_admin.email' => 'admin@example.test',
            'studenthub.initial_admin.password' => 'A-new-secure-test-password',
        ]);

        $this->expectException(RuntimeException::class);
        $this->seed(SyncSuperAdminPasswordSeeder::class);
    }
}
