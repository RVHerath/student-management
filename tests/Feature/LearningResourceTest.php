<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\DegreeProgram;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\LearningResource;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private User $studentUser;

    private CourseOffering $offering;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $this->lecturer = User::factory()->create(['status' => 'active']);
        $this->lecturer->roles()->attach(Role::where('slug', 'lecturer')->firstOrFail());

        $this->studentUser = User::factory()->create(['status' => 'active']);
        $this->studentUser->roles()->attach(Role::where('slug', 'student')->firstOrFail());
        $this->student = Student::forceCreate([
            'user_id' => $this->studentUser->id,
            'reg_no' => 'STU-RES-001',
            'name' => $this->studentUser->name,
            'Address' => 'Test address',
            'dob' => '2000-01-01',
            'Age' => 26,
            'email' => $this->studentUser->email,
            'status' => 'active',
        ]);

        $faculty = Faculty::create([
            'name' => 'Test Faculty',
            'code' => 'TF',
            'status' => 'active',
        ]);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'name' => 'Test Department',
            'code' => 'TD',
            'status' => 'active',
        ]);
        $program = DegreeProgram::create([
            'department_id' => $department->id,
            'name' => 'Test Program',
            'code' => 'TP',
            'duration_years' => 4,
            'status' => 'active',
        ]);
        $this->student->update(['degree_program_id' => $program->id]);
        $course = Course::create([
            'code' => 'RES101',
            'name' => 'Resource Testing',
            'credits' => 3,
            'status' => 'active',
        ]);

        $this->offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'lecturer_user_id' => $this->lecturer->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);

        Enrollment::create([
            'student_id' => $this->student->id,
            'course_offering_id' => $this->offering->id,
            'status' => 'enrolled',
        ]);
    }

    public function test_lecturer_can_publish_private_file_for_enrolled_students_only(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('learning-resources.store'), [
                'course_offering_id' => $this->offering->id,
                'title' => 'Week one notes',
                'resource_type' => 'file',
                'file' => UploadedFile::fake()->createWithContent(
                    'week-one.pdf',
                    "%PDF-1.4\nStudentHub test document\n%%EOF"
                ),
                'status' => 'published',
            ])
            ->assertRedirect(route('learning-resources.index'));

        $resource = LearningResource::firstOrFail();
        $this->assertSame($this->lecturer->id, $resource->created_by);
        $this->assertSame('file', $resource->resource_type);
        Storage::disk('local')->assertExists($resource->file_path);

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.index'))
            ->assertOk()
            ->assertSeeText('Week one notes');

        $this->actingAs($this->studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Learning materials from your teachers')
            ->assertSeeText('Week one notes');

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.file', $resource))
            ->assertOk()
            ->assertDownload('week-one.pdf');

        $otherStudentUser = User::factory()->create(['status' => 'active']);
        $otherStudentUser->roles()->attach(Role::where('slug', 'student')->firstOrFail());
        Student::forceCreate([
            'user_id' => $otherStudentUser->id,
            'reg_no' => 'STU-RES-002',
            'name' => $otherStudentUser->name,
            'Address' => 'Test address',
            'dob' => '2000-01-01',
            'Age' => 26,
            'email' => $otherStudentUser->email,
            'status' => 'active',
        ]);

        $this->actingAs($otherStudentUser)
            ->get(route('learning-resources.file', $resource))
            ->assertNotFound();
    }

    public function test_student_sees_published_resource_for_their_degree_program_without_enrollment_record(): void
    {
        $this->offering->update(['degree_program_id' => $this->student->degree_program_id]);
        Enrollment::where('student_id', $this->student->id)->delete();

        LearningResource::create([
            'course_offering_id' => $this->offering->id,
            'created_by' => $this->lecturer->id,
            'title' => 'Degree program material',
            'resource_type' => 'link',
            'external_url' => 'https://example.test/lesson',
            'status' => 'published',
        ]);

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.index'))
            ->assertOk()
            ->assertSeeText('Degree program material');

        $this->actingAs($this->studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Learning materials from your teachers')
            ->assertSeeText('Degree program material');
    }

    public function test_only_https_links_can_be_published(): void
    {
        $payload = [
            'course_offering_id' => $this->offering->id,
            'title' => 'Course reference',
            'resource_type' => 'link',
            'external_url' => 'https://example.test/course-reference',
            'status' => 'published',
        ];

        $this->actingAs($this->lecturer)
            ->post(route('learning-resources.store'), $payload)
            ->assertRedirect(route('learning-resources.index'));

        $this->assertDatabaseHas('learning_resources', [
            'title' => 'Course reference',
            'external_url' => 'https://example.test/course-reference',
        ]);

        $this->actingAs($this->lecturer)
            ->from(route('learning-resources.create'))
            ->post(route('learning-resources.store'), [
                ...$payload,
                'title' => 'Insecure link',
                'external_url' => 'http://example.test/course-reference',
            ])
            ->assertSessionHasErrors('external_url');
    }

    public function test_enrolled_students_can_view_published_course_images(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('learning-resources.store'), [
                'course_offering_id' => $this->offering->id,
                'title' => 'Course whiteboard',
                'resource_type' => 'file',
                'file' => UploadedFile::fake()->createWithContent(
                    'whiteboard.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                ),
                'status' => 'published',
            ])
            ->assertRedirect(route('learning-resources.index'));

        $resource = LearningResource::firstOrFail();

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.index'))
            ->assertOk()
            ->assertSee(asset('storage/'.$resource->file_path), false)
            ->assertSee('Download image');

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.preview', $resource))
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('content-disposition', 'inline');

        $this->actingAs($this->studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(asset('storage/'.$resource->file_path), false)
            ->assertSee('Download image')
            ->assertSeeText('Course whiteboard');

        $this->get(route('learning-resources.file', $resource))
            ->assertOk()
            ->assertDownload($resource->original_filename);
    }

    public function test_draft_resource_is_only_visible_after_lecturer_publishes_it(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('learning-resources.store'), [
                'course_offering_id' => $this->offering->id,
                'title' => 'Draft course reference',
                'resource_type' => 'link',
                'external_url' => 'https://example.test/draft-reference',
                'status' => 'draft',
            ])
            ->assertRedirect(route('learning-resources.index'));

        $resource = LearningResource::firstOrFail();

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.index'))
            ->assertDontSeeText('Draft course reference');

        $this->actingAs($this->lecturer)
            ->post(route('learning-resources.publish', $resource))
            ->assertRedirect(route('learning-resources.index'));

        $this->assertDatabaseHas('announcements', [
            'target_user_id' => $this->studentUser->id,
            'title' => 'Learning resource published: Draft course reference',
        ]);

        $this->actingAs($this->studentUser)
            ->get(route('learning-resources.index'))
            ->assertSeeText('Draft course reference');
    }

    public function test_student_cannot_create_resources_or_upload_unsupported_file_types(): void
    {
        $this->actingAs($this->studentUser)
            ->post(route('learning-resources.store'), [
                'course_offering_id' => $this->offering->id,
                'title' => 'Not allowed',
                'resource_type' => 'link',
                'external_url' => 'https://example.test/resource',
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->actingAs($this->lecturer)
            ->from(route('learning-resources.create'))
            ->post(route('learning-resources.store'), [
                'course_offering_id' => $this->offering->id,
                'title' => 'Unsupported file',
                'resource_type' => 'file',
                'file' => UploadedFile::fake()->createWithContent('script.svg', '<svg></svg>'),
                'status' => 'published',
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('learning_resources', 0);
    }
}
