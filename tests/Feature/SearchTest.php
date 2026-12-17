<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_list_filter_finds_matching_courses(): void
    {
        $role = $this->createRole('Admin', 'admin');
        $this->grantPermissions($role, ['courses.view']);
        $admin = User::factory()->create(['status' => 'active', 'must_change_password' => false]);
        $admin->roles()->attach($role->id);

        Course::create([
            'code' => 'SEARCH-COURSE',
            'name' => 'Searchable Course',
            'credits' => 3,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('courses.index', ['search' => 'SEARCH-COURSE']))
            ->assertOk()
            ->assertSeeText('Searchable Course')
            ->assertDontSeeText('No courses found');
    }

    private function createRole(string $name, string $slug): Role
    {
        $role = new Role;
        $role->forceFill([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ])->save();

        return $role;
    }

    private function grantPermissions(Role $role, array $slugs): void
    {
        foreach ($slugs as $slug) {
            $permission = new Permission;
            $permission->forceFill(['name' => $slug, 'slug' => $slug])->save();
            $role->permissions()->attach($permission->id);
        }
    }
}
