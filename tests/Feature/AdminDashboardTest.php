<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_uses_shared_layout_and_local_chart_asset(): void
    {
        $role = new Role;
        $role->forceFill([
            'name' => 'Admin',
            'slug' => 'admin',
            'status' => 'active',
        ])->save();

        foreach (['dashboard.view', 'students.view'] as $slug) {
            $permission = new Permission;
            $permission->forceFill(['name' => $slug, 'slug' => $slug])->save();
            $role->permissions()->attach($permission->id);
        }

        $admin = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->roles()->attach($role->id);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard | StudentHub</title>', false)
            ->assertSee('assets/vendor/chart.js/chart.umd.min.js', false)
            ->assertSee('id="monthlyRegistrationChart"', false)
            ->assertDontSee('cdn.jsdelivr.net');
    }
}
