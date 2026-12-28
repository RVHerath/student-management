<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $this->user = User::factory()->create([
            'name' => 'Profile Owner',
            'email' => 'profile.owner@example.test',
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->user->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
    }

    public function test_user_can_update_their_name_and_profile_picture(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeText('My profile')
            ->assertSeeText($this->user->email)
            ->assertSee('class="sidebar-brand sidebar-home-link"', false)
            ->assertSee('class="admin-profile admin-profile-link"', false)
            ->assertSee('class="dashboard-user-avatar"', false)
            ->assertSee('href="'.route('profile.edit').'"', false);

        $this->actingAs($this->user)
            ->put(route('profile.update'), [
                'name' => 'Updated Profile Owner',
                'profile_photo' => UploadedFile::fake()->create('profile.jpg', 50, 'image/jpeg'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertSame('Updated Profile Owner', $this->user->name);
        $this->assertSame('profile.owner@example.test', $this->user->email);
        $this->assertStringStartsWith('profile-photos/', $this->user->profile_photo_path);
        Storage::disk('public')->assertExists($this->user->profile_photo_path);
    }

    public function test_degree_program_header_shows_profile_and_notification_actions(): void
    {
        $this->actingAs($this->user)
            ->get(route('degree-programs.index'))
            ->assertOk()
            ->assertSee('class="dashboard-top-action"', false)
            ->assertSee('aria-label="Notifications"', false)
            ->assertSee('class="dashboard-user-avatar"', false)
            ->assertSee('href="'.route('profile.edit').'"', false);
    }

    public function test_user_can_replace_and_remove_their_profile_picture(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => $this->user->name,
            'profile_photo' => UploadedFile::fake()->create('first.jpg', 50, 'image/jpeg'),
        ])->assertRedirect(route('profile.edit'));

        $firstPhotoPath = $this->user->fresh()->profile_photo_path;

        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => $this->user->name,
            'profile_photo' => UploadedFile::fake()->create('second.png', 50, 'image/png'),
        ])->assertRedirect(route('profile.edit'));

        $secondPhotoPath = $this->user->fresh()->profile_photo_path;
        $this->assertNotSame($firstPhotoPath, $secondPhotoPath);
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($secondPhotoPath);

        $this->actingAs($this->user)->put(route('profile.update'), [
            'name' => $this->user->name,
            'remove_photo' => '1',
        ])->assertRedirect(route('profile.edit'));

        $this->assertNull($this->user->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($secondPhotoPath);
    }

    public function test_invalid_profile_picture_does_not_update_profile(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Should Not Be Saved',
                'profile_photo' => UploadedFile::fake()->create('invalid.gif', 50, 'image/gif'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('profile_photo');

        $this->assertSame('Profile Owner', $this->user->fresh()->name);
        $this->assertNull($this->user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles('profile-photos'));
    }
}
