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

class AnnouncementAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
    }

    public function test_teacher_can_publish_a_pdf_note_and_recipient_can_download_it(): void
    {
        Storage::fake('local');

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $teacher = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $teacher->roles()->attach($adminRole);

        $studentRole = $this->createRole('Announcement Student', 'announcement-student');
        $this->grantPermissions($studentRole, ['notifications.view']);
        $student = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $student->roles()->attach($studentRole);

        $response = $this->actingAs($teacher)->post(route('notifications.store'), [
            'title' => 'Lecture 5 Notes',
            'body' => 'Please review this PDF before class.',
            'audience' => 'individual',
            'target_user_id' => $student->id,
            'attachment' => UploadedFile::fake()->create('lecture-5.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('notifications.index'));

        $announcement = \App\Models\Announcement::firstOrFail();
        $this->assertSame('lecture-5.pdf', $announcement->attachment_name);
        Storage::disk('local')->assertExists($announcement->attachment_path);

        $this->actingAs($student)
            ->get(route('notifications.attachment', $announcement))
            ->assertOk()
            ->assertDownload('lecture-5.pdf');
    }

    public function test_lecturer_role_can_publish_notifications(): void
    {
        $lecturerRole = Role::where('slug', 'lecturer')->firstOrFail();

        $this->assertTrue(
            $lecturerRole->permissions()->where('slug', 'notifications.manage')->exists()
        );
    }

    public function test_teacher_can_publish_an_image_attachment(): void
    {
        Storage::fake('local');

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $teacher = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $teacher->roles()->attach($adminRole);

        $this->actingAs($teacher)->post(route('notifications.store'), [
            'title' => 'Whiteboard photo',
            'body' => 'Today lecture notes.',
            'audience' => 'all',
            'attachment' => UploadedFile::fake()->createWithContent(
                'lecture-board.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            ),
        ])->assertRedirect(route('notifications.index'));

        $announcement = \App\Models\Announcement::firstOrFail();
        $this->assertSame('lecture-board.png', $announcement->attachment_name);
        Storage::disk('local')->assertExists($announcement->attachment_path);
    }

    public function test_teacher_can_publish_a_google_drive_link(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $teacher = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $teacher->roles()->attach($adminRole);

        $this->actingAs($teacher)->post(route('notifications.store'), [
            'title' => 'Lecture 6 Slides',
            'body' => 'Open the shared slides in Google Drive.',
            'audience' => 'students',
            'drive_url' => 'https://drive.google.com/file/d/example/view',
        ])->assertRedirect(route('notifications.index'));

        $announcement = \App\Models\Announcement::firstOrFail();
        $this->assertSame('https://drive.google.com/file/d/example/view', $announcement->drive_url);
        $this->assertNull($announcement->attachment_path);
    }

    public function test_teacher_can_upload_a_word_document(): void
    {
        Storage::fake('local');

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $teacher = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $teacher->roles()->attach($adminRole);

        $this->actingAs($teacher)->post(route('notifications.store'), [
            'title' => 'Week 6 Handout',
            'body' => 'Download and read the handout.',
            'audience' => 'students',
            'attachment' => UploadedFile::fake()->create(
                'week-6-handout.docx',
                100,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ),
        ])->assertRedirect(route('notifications.index'));

        $announcement = \App\Models\Announcement::firstOrFail();
        $this->assertSame('week-6-handout.docx', $announcement->attachment_name);
        Storage::disk('local')->assertExists($announcement->attachment_path);
    }

    public function test_attachment_is_rejected_when_the_file_type_is_not_supported(): void
    {
        Storage::fake('local');

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $teacher = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $teacher->roles()->attach($adminRole);

        $this->actingAs($teacher)
            ->from(route('notifications.index'))
            ->post(route('notifications.store'), [
                'title' => 'Invalid attachment',
                'body' => 'This upload should be rejected.',
                'audience' => 'all',
                'attachment' => UploadedFile::fake()->create('note.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('announcements', 0);
    }

    private function createRole(string $name, string $slug): Role
    {
        return Role::forceCreate([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function grantPermissions(Role $role, array $permissionSlugs): void
    {
        $permissions = \App\Models\Permission::whereIn('slug', $permissionSlugs)->get();
        $role->permissions()->sync($permissions->pluck('id'));
    }
}
