<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $this->superAdmin = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->superAdmin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
    }

    public function test_only_super_admin_can_view_and_manage_role_permissions(): void
    {
        foreach (['roles.view', 'roles.manage', 'permissions.view', 'permissions.manage'] as $permission) {
            $this->assertFalse($this->admin->hasPermission($permission));
        }

        $lecturerRole = Role::where('slug', 'lecturer')->firstOrFail();
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('roles.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('roles.permissions.edit', $lecturerRole))
            ->assertForbidden();

        $studentPermission = Permission::where('slug', 'students.view')->firstOrFail();
        $profilePermission = Permission::where('slug', 'profile.view')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('roles.permissions.update', $lecturerRole), [
                'permissions' => [$studentPermission->id],
            ])
            ->assertForbidden();

        $rolesResponse = $this->actingAs($this->superAdmin)
            ->get(route('roles.index'));

        $rolesResponse->assertOk()
            ->assertSeeText('Roles & Permissions')
            ->assertDontSee('<h2>Super Admin</h2>', false)
            ->assertDontSee('href="'.route('roles.permissions.edit', $superAdminRole).'"', false);
        $this->assertSame(
            1,
            substr_count($rolesResponse->getContent(), 'href="'.route('roles.index').'"')
        );

        $this->actingAs($this->superAdmin)
            ->get(route('roles.permissions.edit', $superAdminRole))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->put(route('roles.permissions.update', $superAdminRole), [
                'permissions' => [$studentPermission->id],
            ])
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->put(route('roles.permissions.update', $lecturerRole), [
                'permissions' => [$studentPermission->id],
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $lecturerRole->id,
            'permission_id' => $studentPermission->id,
        ]);
        $this->assertDatabaseMissing('role_permissions', [
            'role_id' => $lecturerRole->id,
            'permission_id' => $profilePermission->id,
        ]);
    }

    public function test_users_without_super_admin_role_cannot_open_roles_page(): void
    {
        $lecturer = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $lecturer->roles()->attach(Role::where('slug', 'lecturer')->firstOrFail());

        $this->actingAs($lecturer)
            ->get(route('roles.index'))
            ->assertForbidden();
    }
}
