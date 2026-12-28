<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach($adminRole->id);
    }

    public function test_dashboard_filters_student_status_and_uses_selected_chart_range(): void
    {
        $this->createStudent('STU-Z', 'Zara Student', 'withdrawn');
        $this->createStudent('STU-A', 'Ari Student', 'withdrawn');
        $this->createStudent('STU-X', 'Active Student', 'active');

        $this->actingAs($this->admin)
            ->get(route('dashboard', [
                'status' => 'withdrawn',
                'sort' => 'reg_no',
                'direction' => 'asc',
                'chart_range' => 3,
            ]))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->total() === 2
                && $students->getCollection()->pluck('reg_no')->all() === ['STU-A', 'STU-Z'])
            ->assertViewHas('monthlyRegistrations', fn ($months) => $months->count() === 3);
    }

    public function test_student_csv_export_keeps_filters_and_neutralizes_spreadsheet_formulas(): void
    {
        $this->createStudent('STU-CSV', '=HYPERLINK("https://example.test")');
        $this->createStudent('STU-OTHER', 'Withdrawn Student', 'withdrawn');

        $response = $this->actingAs($this->admin)
            ->get(route('dashboard.students.export', [
                'status' => 'active',
                'search' => 'STU-CSV',
            ]));

        $response->assertOk()->assertDownload();
        $this->assertStringContainsString(
            "'=HYPERLINK",
            $response->streamedContent()
        );
        $this->assertStringNotContainsString('Withdrawn Student', $response->streamedContent());
    }

    public function test_non_admin_cannot_export_the_global_student_directory(): void
    {
        $hod = User::factory()->create(['status' => 'active']);
        $hod->roles()->attach(Role::where('slug', 'hod')->firstOrFail()->id);

        $this->actingAs($hod)
            ->get(route('dashboard.students.export'))
            ->assertForbidden();
    }

    public function test_dashboard_notification_badge_counts_only_visible_unread_announcements(): void
    {
        $read = Announcement::create([
            'created_by' => $this->admin->id,
            'title' => 'Read notice',
            'body' => 'This notice is already read.',
            'audience' => 'all',
            'published_at' => now(),
        ]);
        AnnouncementRead::create([
            'announcement_id' => $read->id,
            'user_id' => $this->admin->id,
            'read_at' => now(),
        ]);

        Announcement::create([
            'created_by' => $this->admin->id,
            'title' => 'Unread notice',
            'body' => 'This notice is unread.',
            'audience' => 'all',
            'published_at' => now(),
        ]);

        Announcement::create([
            'created_by' => $this->admin->id,
            'target_user_id' => User::factory()->create()->id,
            'title' => 'Private notice',
            'body' => 'This notice belongs to someone else.',
            'audience' => 'individual',
            'published_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Notifications, 1 unread"', false);
    }

    public function test_student_lifecycle_events_are_recorded_and_shown_in_recent_activity(): void
    {
        config(['mail.default' => 'log']);

        $this->actingAs($this->admin)
            ->post(route('student.store'), [
                'reg_no' => 'STU-LIFE',
                'name' => 'Lifecycle Student',
                'email' => 'lifecycle@example.test',
                'Address' => 'Campus Road',
                'dob' => '2002-01-15',
                'Age' => 24,
                'phone' => '0771234567',
                'gender' => 'other',
            ])
            ->assertRedirect(route('dashboard'));

        $student = Student::where('reg_no', 'STU-LIFE')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('student-accounts.activate', $student))
            ->assertRedirect(route('student-accounts.pending'));

        $this->actingAs($this->admin)
            ->put(route('student.update', $student->id), [
                'reg_no' => 'STU-LIFE',
                'name' => 'Updated Lifecycle Student',
                'email' => 'lifecycle@example.test',
                'Address' => 'Campus Road',
                'dob' => '2002-01-15',
                'Age' => 24,
                'phone' => '0771234567',
                'gender' => 'other',
            ])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->admin)
            ->delete(route('student.delete', $student->id))
            ->assertRedirect(route('dashboard'));

        $this->assertSame(
            ['account_approved', 'registered', 'updated', 'withdrawn'],
            DB::table('student_activities')
                ->where('student_id', $student->id)
                ->orderBy('event_type')
                ->pluck('event_type')
                ->sort()
                ->values()
                ->all()
        );

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Recent activity')
            ->assertSeeText('Student withdrawn');
    }

    public function test_self_registered_students_are_included_in_recent_activity(): void
    {
        $this->post(route('student.self-register.store'), [
            'reg_no' => 'STU-SELF',
            'name' => 'Self Registered Student',
            'email' => 'self-registered@example.test',
            'Address' => 'Campus Road',
            'dob' => '2002-01-15',
            'Age' => 24,
            'phone' => '0771234567',
            'gender' => 'other',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
        ])->assertRedirect(route('admin.login'));

        $student = Student::where('reg_no', 'STU-SELF')->firstOrFail();

        $this->assertDatabaseHas('student_activities', [
            'student_id' => $student->id,
            'actor_id' => $student->user_id,
            'event_type' => 'registered',
        ]);
    }

    private function createStudent(string $regNo, string $name, string $status = 'active'): Student
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => strtolower($regNo).'@example.test',
            'status' => 'active',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'reg_no' => $regNo,
            'name' => $name,
            'email' => $user->email,
            'Address' => 'Campus Road',
            'dob' => '2000-01-01',
            'Age' => 26,
            'phone' => '0771234567',
            'gender' => 'other',
            'status' => $status,
        ]);
    }
}
