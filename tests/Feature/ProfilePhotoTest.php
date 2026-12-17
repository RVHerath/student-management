<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_user_can_upload_a_photo_that_other_signed_in_users_can_view(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);

        $this->actingAs($owner)
            ->put(route('profile.photo.update'), [
                'photo' => $this->profilePhotoUpload(),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Profile photo updated.');

        $photoPath = $owner->fresh()->profile_photo_path;
        $this->assertNotNull($photoPath);
        Storage::disk('local')->assertExists($photoPath);

        $this->actingAs($owner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('src="'.route('profile-photos.show', $owner, false).'"', false);

        $response = $this->actingAs($viewer)
            ->get(route('profile-photos.show', $owner))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_guests_cannot_view_a_profile_photo(): void
    {
        $user = User::factory()->create([
            'status' => 'active',
            'profile_photo_path' => 'profile-photos/1/avatar.jpg',
        ]);

        $this->get(route('profile-photos.show', $user))
            ->assertRedirect(route('admin.login'));
    }

    public function test_profile_photo_upload_rejects_non_image_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->profile_photo_path);
        $this->assertEmpty(Storage::disk('local')->allFiles('profile-photos'));
    }

    public function test_user_can_remove_their_profile_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)->put(route('profile.photo.update'), [
            'photo' => $this->profilePhotoUpload(),
        ])->assertRedirect(route('profile.edit'));

        $photoPath = $user->fresh()->profile_photo_path;
        $this->assertNotNull($photoPath);

        $this->actingAs($user)
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Profile photo removed.');

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('local')->assertMissing($photoPath);
    }

    private function profilePhotoUpload(): UploadedFile
    {
        $contents = file_get_contents(base_path('public/assets/pages/auth/login/images/abcd.jpg'));

        return UploadedFile::fake()->createWithContent('profile.jpg', $contents);
    }
}
