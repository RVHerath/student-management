<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\DegreeProgram;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Examination;
use App\Models\Faculty;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Permission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Role;
use App\Models\Student;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Notifications\StudentAccountApproved;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcademicModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = $this->createRole('Admin', 'admin');
        $this->admin = User::factory()->create(['status' => 'active']);

        $this->grantPermissions($role, [
            'courses.view',
            'courses.manage',
            'course_offerings.view',
            'course_offerings.manage',
            'enrollments.view',
            'enrollments.manage',
            'attendance.view',
            'attendance.mark',
            'quizzes.view',
            'quizzes.manage',
            'examinations.view',
            'examinations.manage',
            'results.enter',
            'results.publish',
            'timetable.view',
            'timetable.manage',
            'finance.view',
            'finance.manage',
            'notifications.view',
            'notifications.manage',
            'reports.view',
            'reports.export',
            'students.update',
            'lecturers.manage',
        ]);

        $this->admin->roles()->attach($role->id);
    }

    public function test_admin_can_create_staff_accounts_with_password_setup_email(): void
    {
        Notification::fake();

        $lecturerRole = $this->createRole('Lecturer', 'lecturer');
        $this->grantPermissions($lecturerRole, ['dashboard.view']);
        $hodRole = $this->createRole('HOD', 'hod');
        $this->grantPermissions($hodRole, ['dashboard.view']);
        $faculty = Faculty::create([
            'name' => 'Faculty of Computing',
            'code' => 'FOC',
            'status' => 'active',
        ]);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'name' => 'Information Technology',
            'code' => 'IT',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get(route('staff-accounts.create'))
            ->assertOk()
            ->assertSeeText('Add a staff member')
            ->assertSeeText('Lecturer')
            ->assertSeeText('HOD')
            ->assertSeeText('verify their email first')
            ->assertDontSee('value="admin"', false)
            ->assertDontSee('name="password"');

        $this->actingAs($this->admin)
            ->post(route('staff-accounts.store'), [
                'name' => 'New Lecturer',
                'email' => 'lecturer@example.test',
                'role' => 'lecturer',
            ])
            ->assertRedirect(route('staff-accounts.index'))
            ->assertSessionHas('success');

        $lecturer = User::where('email', 'lecturer@example.test')->firstOrFail();
        $this->assertSame('active', $lecturer->status);
        $this->assertTrue($lecturer->must_change_password);
        $this->assertTrue($lecturer->hasAnyRole(['lecturer']));
        Notification::assertSentTo($lecturer, VerifyAccountEmail::class);
        Notification::assertNotSentTo($lecturer, ResetPassword::class);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $lecturer->email]);

        $this->actingAs($this->admin)
            ->post(route('staff-accounts.store'), [
                'name' => 'New HOD',
                'email' => 'hod@example.test',
                'role' => 'hod',
                'department_id' => $department->id,
            ])
            ->assertRedirect(route('staff-accounts.index'))
            ->assertSessionHas('success');

        $hod = User::where('email', 'hod@example.test')->firstOrFail();
        $this->assertTrue($hod->hasAnyRole(['hod']));
        $this->assertSame($department->id, $hod->department_id);
        Notification::assertSentTo($hod, VerifyAccountEmail::class);

        $this->actingAs($this->admin)
            ->from(route('staff-accounts.create'))
            ->post(route('staff-accounts.store'), [
                'name' => 'Unauthorized Admin',
                'email' => 'unauthorized.admin@example.test',
                'role' => 'admin',
            ])
            ->assertRedirect(route('staff-accounts.create'))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized.admin@example.test']);

        $this->actingAs($this->admin)
            ->get(route('staff-accounts.index'))
            ->assertOk()
            ->assertSeeText('Resend verification email')
            ->assertDontSeeText('Email password reset link')
            ->assertDontSeeText('Temporary password')
            ->assertDontSee('name="password"');

        $verification = Notification::sent($lecturer, VerifyAccountEmail::class)->first();
        $this->get($verification->toMail($lecturer)->actionUrl)
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');
        Notification::assertSentTo($lecturer, ResetPassword::class);

        $setupLink = Notification::sent($lecturer, ResetPassword::class)->first();
        $newPassword = 'Lecturer-New-Password-123!';
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->post(route('password.update'), [
            'token' => $setupLink->token,
            'email' => $lecturer->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $lecturer->id,
            'must_change_password' => false,
        ]);
        $this->post(route('admin.authenticate'), [
            'email' => $lecturer->email,
            'password' => $newPassword,
        ])->assertRedirect(route('staff.dashboard'));

        $this->get(route('staff.dashboard'))->assertOk();
    }

    public function test_super_admin_can_create_and_manage_admin_accounts(): void
    {
        Notification::fake();

        $superAdminRole = $this->createRole('Super Admin', 'super-admin');
        $this->grantPermissions($superAdminRole, ['lecturers.manage']);
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach($superAdminRole->id);

        $this->actingAs($superAdmin)
            ->get(route('staff-accounts.create'))
            ->assertOk()
            ->assertSee('value="admin"', false);

        $this->actingAs($superAdmin)
            ->post(route('staff-accounts.store'), [
                'name' => 'New Admin',
                'email' => 'new.admin@example.test',
                'role' => 'admin',
            ])
            ->assertRedirect(route('staff-accounts.index'))
            ->assertSessionHas('success');

        $adminAccount = User::where('email', 'new.admin@example.test')->firstOrFail();
        $this->assertTrue($adminAccount->hasAnyRole(['admin']));
        $this->assertSame('active', $adminAccount->status);
        $this->assertTrue($adminAccount->must_change_password);
        Notification::assertSentTo($adminAccount, VerifyAccountEmail::class);
        Notification::assertNotSentTo($adminAccount, ResetPassword::class);

        $this->actingAs($superAdmin)
            ->get(route('staff-accounts.index'))
            ->assertOk()
            ->assertSeeText('new.admin@example.test');

        $this->actingAs($this->admin)
            ->get(route('staff-accounts.index'))
            ->assertOk()
            ->assertDontSeeText('new.admin@example.test');

        $this->actingAs($superAdmin)
            ->put(route('staff-accounts.status', $adminAccount), ['status' => 'inactive'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('inactive', $adminAccount->fresh()->status);
    }

    public function test_staff_account_is_created_and_can_receive_a_setup_email_later_if_mailer_is_log_only(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);

        $lecturerRole = $this->createRole('Lecturer', 'lecturer');
        $this->grantPermissions($lecturerRole, ['dashboard.view']);

        $this->actingAs($this->admin)
            ->post(route('staff-accounts.store'), [
                'name' => 'Mail Pending Lecturer',
                'email' => 'mail.pending.lecturer@example.test',
                'role' => 'lecturer',
            ])
            ->assertRedirect(route('staff-accounts.index'))
            ->assertSessionHas('warning');

        $lecturer = User::where('email', 'mail.pending.lecturer@example.test')->firstOrFail();
        $this->assertSame('active', $lecturer->status);
        $this->assertTrue($lecturer->must_change_password);
        Notification::assertNothingSent();

        config(['mail.default' => 'array']);
        $this->actingAs($this->admin)
            ->from(route('staff-accounts.index'))
            ->post(route('staff-accounts.resend-setup-email', $lecturer))
            ->assertRedirect(route('staff-accounts.index'))
            ->assertSessionHas('success');

        Notification::assertSentTo($lecturer, VerifyAccountEmail::class);
    }

    public function test_hod_cannot_create_staff_accounts(): void
    {
        $hodRole = $this->createRole('HOD', 'hod');
        $this->grantPermissions($hodRole, ['lecturers.manage']);
        $hod = User::factory()->create(['status' => 'active']);
        $hod->roles()->attach($hodRole->id);

        $this->actingAs($hod)
            ->get(route('staff-accounts.create'))
            ->assertForbidden();
    }

    public function test_admin_can_create_a_course_linked_to_a_degree_program(): void
    {
        $program = $this->createProgram();

        $this->actingAs($this->admin)
            ->post(route('courses.store'), [
                'code' => 'COMP101',
                'name' => 'Introduction to Computing',
                'credits' => 3,
                'status' => 'active',
                'degree_program_ids' => [$program->id],
            ])
            ->assertRedirect(route('courses.index'));

        $course = Course::where('code', 'COMP101')->firstOrFail();
        $this->assertDatabaseHas('course_degree_program', [
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Introduction to Computing');
    }

    public function test_admin_can_approve_an_admin_created_student_and_email_a_password_setup_link(): void
    {
        Notification::fake();

        $studentRole = $this->createRole('Pending Student', 'pending-student');
        $this->grantPermissions($studentRole, ['dashboard.view']);
        $studentUser = User::factory()->create([
            'name' => 'Pending Student',
            'status' => 'pending',
            'email' => 'pending.student@example.test',
            'must_change_password' => true,
        ]);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU0002', 'Pending Student', $studentUser);

        $this->actingAs($this->admin)
            ->get(route('student-accounts.pending'))
            ->assertOk()
            ->assertSeeText('Pending Student')
            ->assertSeeText('Approve account')
            ->assertDontSee('temporary_password')
            ->assertDontSeeText('Temporary password');

        $this->actingAs($this->admin)
            ->post(route('student-accounts.activate', $student))
            ->assertRedirect(route('student-accounts.pending'))
            ->assertSessionHas('success');

        Notification::assertSentTo($studentUser, ResetPassword::class);

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'status' => 'active',
            'must_change_password' => true,
        ]);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $studentUser->email,
        ]);

        $setupLink = Notification::sent($studentUser, ResetPassword::class)->first();
        $newPassword = 'NewStudentPassword-123!';
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->post(route('password.update'), [
            'token' => $setupLink->token,
            'email' => $studentUser->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->post(route('admin.authenticate'), [
            'email' => $studentUser->email,
            'password' => $newPassword,
        ])->assertRedirect(route('student.dashboard'));

        $this->get(route('student.dashboard'))
            ->assertOk();
    }

    public function test_campus_staff_registers_student_with_a_degree_program(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), ['students.create']);
        $this->createRole('Student', 'student');
        $program = $this->createProgram('COMP', 'Computing');

        $this->actingAs($this->admin)
            ->get(route('student.register'))
            ->assertOk()
            ->assertSeeText('Degree program')
            ->assertSee('COMP · Computing Degree')
            ->assertSeeText('Year 3, Semester 1');

        $this->actingAs($this->admin)
            ->from(route('student.register'))
            ->post(route('student.store'), [
                'reg_no' => 'STU0010',
                'degree_program_id' => $program->id,
                'name' => 'Program Student',
                'email' => 'program.student@example.test',
                'Address' => 'Campus Road',
                'dob' => '2005-04-15',
                'Age' => 21,
                'phone' => '0771234567',
                'gender' => 'other',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $student = Student::where('reg_no', 'STU0010')->firstOrFail();
        $this->assertSame($program->id, $student->degree_program_id);
        $this->assertSame($program->id, $student->degreeProgram->id);
        $this->assertSame('pending', $student->user->status);
    }

    public function test_campus_staff_cannot_register_student_without_an_active_degree_program(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), ['students.create']);
        $this->createRole('Student', 'student');

        $this->actingAs($this->admin)
            ->from(route('student.register'))
            ->post(route('student.store'), [
                'reg_no' => 'STU0011',
                'name' => 'Unassigned Student',
                'email' => 'unassigned.student@example.test',
                'Address' => 'Campus Road',
                'dob' => '2005-04-15',
                'Age' => 21,
                'phone' => '0771234567',
                'gender' => 'other',
            ])
            ->assertRedirect(route('student.register'))
            ->assertSessionHasErrors('degree_program_id');

        $this->assertDatabaseMissing('users', ['email' => 'unassigned.student@example.test']);
    }

    public function test_public_student_registration_points_applicants_to_the_registration_form(): void
    {
        $this->get(route('student.registration-info'))
            ->assertOk()
            ->assertSeeText('registration request')
            ->assertSee(route('student.self-register.create'))
            ->assertDontSee('name="reg_no"', false);

        $this->post('/student/register')
            ->assertStatus(405);
    }

    public function test_approval_with_log_mailer_warns_that_no_email_was_delivered(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);

        $studentRole = $this->createRole('Student', 'student');
        $studentUser = User::factory()->create([
            'status' => 'pending',
            'must_change_password' => false,
        ]);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU0098', 'Log Mail Student', $studentUser);

        $this->actingAs($this->admin)
            ->post(route('student-accounts.activate', $student))
            ->assertRedirect(route('student-accounts.pending'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'status' => 'active',
        ]);
        Notification::assertNothingSent();
    }

    public function test_course_offering_requires_a_linked_program_and_active_lecturer(): void
    {
        $program = $this->createProgram();
        $otherProgram = $this->createProgram('BUS', 'Business');
        $course = Course::create([
            'code' => 'COMP201',
            'name' => 'Data Structures',
            'credits' => 4,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);

        $lecturerRole = $this->createRole('Lecturer', 'lecturer');
        $lecturer = User::factory()->create(['status' => 'active']);
        $lecturer->roles()->attach($lecturerRole->id);

        $payload = [
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'lecturer_user_id' => $lecturer->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ];

        $this->actingAs($this->admin)
            ->post(route('course-offerings.store'), $payload)
            ->assertRedirect(route('course-offerings.index'));

        $this->assertDatabaseHas('course_offerings', [
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'lecturer_user_id' => $lecturer->id,
            'academic_year' => '2026/2027',
        ]);

        $this->actingAs($this->admin)
            ->post(route('course-offerings.store'), $payload)
            ->assertSessionHasErrors('course_id');

        $this->actingAs($this->admin)
            ->post(route('course-offerings.store'), array_merge($payload, [
                'degree_program_id' => $otherProgram->id,
            ]))
            ->assertSessionHasErrors('degree_program_id');
    }

    public function test_enrollment_rejects_duplicate_student_offering_pairs(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'COMP301',
            'name' => 'Databases',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $student = new Student;
        $student->forceFill([
            'reg_no' => 'STU1001',
            'name' => 'Sample Student',
            'Address' => 'Campus',
            'dob' => '2005-01-01',
            'Age' => 21,
            'status' => 'active',
        ])->save();

        $payload = [
            'student_id' => $student->id,
            'course_offering_id' => $offering->id,
        ];

        $this->actingAs($this->admin)
            ->post(route('enrollments.store'), $payload)
            ->assertRedirect(route('enrollments.index'));

        $this->actingAs($this->admin)
            ->post(route('enrollments.store'), $payload)
            ->assertSessionHasErrors('course_offering_id');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_student_portal_only_shows_the_authenticated_students_enrollments(): void
    {
        $studentRole = $this->createRole('Student', 'student');
        $this->grantPermissions($studentRole, [
            'dashboard.view',
            'courses.view',
            'course_offerings.view',
            'enrollments.view',
        ]);

        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU2001', 'Student One', $studentUser);
        $otherStudent = $this->createStudent('STU2002', 'Student Two');
        $program = $this->createProgram();

        foreach ([
            ['code' => 'COMP401', 'name' => 'Algorithms', 'student' => $student],
            ['code' => 'COMP402', 'name' => 'Networks', 'student' => $otherStudent],
        ] as $courseData) {
            $course = Course::create([
                'code' => $courseData['code'],
                'name' => $courseData['name'],
                'credits' => 3,
                'status' => 'active',
            ]);
            $course->degreePrograms()->attach($program->id);
            $offering = CourseOffering::create([
                'course_id' => $course->id,
                'degree_program_id' => $program->id,
                'academic_year' => '2026/2027',
                'semester' => 1,
                'status' => 'open',
            ]);
            $courseData['student']->enrollments()->create([
                'course_offering_id' => $offering->id,
                'status' => 'enrolled',
            ]);
        }

        $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Algorithms')
            ->assertDontSee('Networks')
            ->assertDontSeeText('My Student Portal');

        $this->actingAs($studentUser)
            ->get(route('enrollments.index'))
            ->assertOk()
            ->assertSee('STU2001')
            ->assertDontSee('STU2002');
    }

    public function test_attendance_is_marked_only_for_students_enrolled_in_the_offering(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'COMP501',
            'name' => 'Operating Systems',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $student = $this->createStudent('STU3001', 'Attendance Student');
        $student->enrollments()->create([
            'course_offering_id' => $offering->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($this->admin)
            ->post(route('attendance.sessions.store'), [
                'course_offering_id' => $offering->id,
                'held_on' => now()->toDateString(),
                'topic' => 'Process scheduling',
            ])
            ->assertRedirect(route('attendance.index'));

        $session = AttendanceSession::firstOrFail();
        $this->actingAs($this->admin)
            ->put(route('attendance.sessions.update', $session), [
                'attendance' => [
                    ['student_id' => $student->id, 'status' => 'present'],
                ],
            ])
            ->assertRedirect(route('attendance.sessions.show', $session));

        $this->assertDatabaseHas('attendance_records', [
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->put(route('attendance.sessions.update', $session), [
                'attendance' => [
                    ['student_id' => $student->id + 999, 'status' => 'present'],
                ],
            ])
            ->assertSessionHasErrors('attendance');
    }

    public function test_student_quiz_attempts_are_auto_marked_then_published_with_essay_feedback(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'COMP601',
            'name' => 'Software Design',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $studentRole = $this->createRole('Student', 'student');
        $this->grantPermissions($studentRole, ['dashboard.view', 'quizzes.view', 'notifications.view']);
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU4001', 'Quiz Student', $studentUser);
        $student->enrollments()->create([
            'course_offering_id' => $offering->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Quizzes from your teachers')
            ->assertSee('href="'.route('quizzes.index').'"', false);

        $this->actingAs($studentUser)
            ->get(route('quizzes.index'))
            ->assertOk()
            ->assertSeeText('Your lecturer must publish a quiz, and you must be enrolled in that course offering before it appears here.');

        $this->actingAs($this->admin)
            ->get(route('quizzes.create'))
            ->assertOk()
            ->assertSee('class="form-select correct-answer-input"', false)
            ->assertSee('data-option', false);

        $this->actingAs($this->admin)
            ->post(route('quizzes.store'), [
                'course_offering_id' => $offering->id,
                'title' => 'Invalid MCQ',
                'duration_minutes' => 30,
                'max_attempts' => 1,
                'opens_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                'closes_at' => now()->addHour()->format('Y-m-d H:i:s'),
                'status' => 'draft',
                'questions' => [[
                    'type' => 'mcq',
                    'prompt' => 'Which principle hides internal state?',
                    'marks' => 2,
                    'options' => ['Encapsulation', '', '', ''],
                    'correct_answer' => 'Encapsulation',
                ]],
            ])
            ->assertSessionHasErrors([
                'questions.0.options' => 'For MCQ, add at least two non-empty options and choose one as the correct answer.',
            ]);

        $this->assertDatabaseCount('quizzes', 0);

        $this->actingAs($this->admin)
            ->post(route('quizzes.store'), [
                'course_offering_id' => $offering->id,
                'title' => 'Design Fundamentals',
                'description' => 'Answer each question carefully.',
                'duration_minutes' => 30,
                'max_attempts' => 1,
                'opens_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                'closes_at' => now()->addHour()->format('Y-m-d H:i:s'),
                'status' => 'published',
                'questions' => [
                    1797683515776 => [
                        'type' => 'mcq',
                        'prompt' => 'Which principle hides internal state?',
                        'marks' => 2,
                        'options' => ['Encapsulation', 'Inheritance', '', ''],
                        'correct_answer' => 'encapsulation',
                    ],
                    1797683515777 => [
                        'type' => 'essay',
                        'prompt' => 'Explain why modularity matters.',
                        'marks' => 3,
                    ],
                ],
            ])
            ->assertRedirect(route('quizzes.index'));

        $quiz = Quiz::firstOrFail();
        $this->assertSame([0, 1], $quiz->questions()->pluck('sort_order')->all());
        $this->assertDatabaseHas('announcements', [
            'target_user_id' => $studentUser->id,
            'title' => 'Quiz published: Design Fundamentals',
        ]);
        $this->actingAs($studentUser)
            ->get(route('quizzes.index'))
            ->assertOk()
            ->assertSeeText('Design Fundamentals')
            ->assertDontSeeText('Create quiz');

        $this->actingAs($studentUser)
            ->get(route('quizzes.create'))
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->post(route('quizzes.store'), [])
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get(route('quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Design Fundamentals')
            ->assertDontSee('Encapsulation');

        $this->actingAs($studentUser)
            ->post(route('quizzes.attempts.store', $quiz))
            ->assertRedirect();
        $attempt = QuizAttempt::firstOrFail();
        $mcq = $quiz->questions()->where('type', 'mcq')->firstOrFail();
        $essay = $quiz->questions()->where('type', 'essay')->firstOrFail();

        $this->actingAs($studentUser)
            ->get(route('quiz-attempts.show', $attempt))
            ->assertOk()
            ->assertSee('Which principle hides internal state?')
            ->assertSee('Encapsulation')
            ->assertDontSee('(Correct)');

        $this->actingAs($studentUser)
            ->post(route('quiz-attempts.submit', $attempt), [
                'responses' => [
                    $mcq->id => 'Encapsulation',
                    $essay->id => 'Modularity makes systems easier to change.',
                ],
            ])
            ->assertRedirect(route('quizzes.show', $quiz));

        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(2, $attempt->score);

        $this->actingAs($this->admin)
            ->post(route('quizzes.results.publish', $quiz))
            ->assertUnprocessable();

        $this->actingAs($studentUser)
            ->from(route('quizzes.show', $quiz))
            ->post(route('quizzes.attempts.store', $quiz))
            ->assertSessionHasErrors('quiz');

        $this->actingAs($this->admin)
            ->post(route('quiz-attempts.grade', $attempt), [
                'responses' => [
                    $essay->id => [
                        'marks' => 2.5,
                        'feedback' => 'Good explanation.',
                    ],
                ],
            ])
            ->assertRedirect();
        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertEquals(4.5, $attempt->score);

        $this->actingAs($this->admin)
            ->post(route('quizzes.results.publish', $quiz))
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->get(route('quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Good explanation.')
            ->assertSee('4.5 marks');

        $this->actingAs($studentUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Quiz results published: Design Fundamentals');
    }

    public function test_exam_marks_are_scoped_to_enrolled_students_and_hidden_until_published(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'COMP701',
            'name' => 'Networks',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $studentRole = $this->createRole('Student', 'student');
        $this->grantPermissions($studentRole, ['examinations.view']);
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU5001', 'Exam Student', $studentUser);
        $student->enrollments()->create([
            'course_offering_id' => $offering->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($this->admin)
            ->post(route('examinations.store'), [
                'course_offering_id' => $offering->id,
                'title' => 'Networks Final',
                'type' => 'final',
                'scheduled_at' => now()->addWeek()->format('Y-m-d H:i:s'),
                'duration_minutes' => 120,
                'max_marks' => 100,
            ])
            ->assertRedirect(route('examinations.index'));
        $examination = Examination::firstOrFail();

        $this->actingAs($studentUser)
            ->get(route('examinations.show', $examination))
            ->assertOk()
            ->assertSee('Results have not been published')
            ->assertDontSee('88');

        $this->actingAs($this->admin)
            ->put(route('examinations.results.store', $examination), [
                'results' => [
                    ['student_id' => $student->id, 'marks' => 88, 'feedback' => 'Strong work.'],
                ],
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('exam_results', [
            'examination_id' => $examination->id,
            'student_id' => $student->id,
            'marks' => 88,
            'percentage' => 88.00,
            'grade_letter' => 'A',
            'grade_points' => 4.00,
        ]);

        $this->actingAs($this->admin)
            ->post(route('examinations.results.publish', $examination))
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->get(route('examinations.show', $examination))
            ->assertOk()
            ->assertSee('88.00 / 100')
            ->assertSee('88.0%')
            ->assertSee('A')
            ->assertSee('4.00 GPA')
            ->assertSee('Strong work.');
    }

    public function test_timetable_rejects_overlapping_room_bookings(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'COMP801',
            'name' => 'Distributed Systems',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $payload = [
            'course_offering_id' => $offering->id,
            'weekday' => 2,
            'starts_at' => '10:00',
            'ends_at' => '11:00',
            'room' => 'Lab 1',
        ];

        $this->actingAs($this->admin)
            ->post(route('timetable.store'), $payload)
            ->assertRedirect(route('timetable.index'));
        $this->assertDatabaseCount('timetable_entries', 1);

        $otherCourse = Course::create([
            'code' => 'COMP802',
            'name' => 'Cloud Computing',
            'credits' => 3,
            'status' => 'active',
        ]);
        $otherCourse->degreePrograms()->attach($program->id);
        $otherOffering = CourseOffering::create([
            'course_id' => $otherCourse->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $this->actingAs($this->admin)
            ->post(route('timetable.store'), array_merge($payload, [
                'starts_at' => '10:30',
                'ends_at' => '11:30',
                'course_offering_id' => $otherOffering->id,
            ]))
            ->assertSessionHasErrors('starts_at');

        $this->assertSame(1, TimetableEntry::count());
    }

    public function test_student_submits_bank_receipt_and_finance_approves_payment(): void
    {
        config([
            'services.bank_transfer.bank_name' => 'Commercial Bank',
            'services.bank_transfer.account_name' => 'StudentHub',
            'services.bank_transfer.account_number' => '1234567890',
            'services.bank_transfer.branch' => 'Colombo',
            'services.bank_transfer.currency' => 'LKR',
        ]);
        Storage::fake('local');

        $studentRole = $this->createRole('Fee Student', 'fee-student');
        $this->grantPermissions($studentRole, ['finance.view']);
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU6001', 'Fee Student', $studentUser);
        $invoice = FeeInvoice::create([
            'student_id' => $student->id,
            'created_by' => $this->admin->id,
            'description' => 'Semester fee',
            'term' => '2026/2027 S1',
            'amount' => 2500,
            'currency' => 'LKR',
        ]);

        $this->actingAs($studentUser)
            ->post(route('fees.checkout', $invoice))
            ->assertOk()
            ->assertViewIs('fees.bank-transfer')
            ->assertSeeText('Commercial Bank')
            ->assertSeeText('1234567890');
        $payment = FeePayment::firstOrFail();

        $this->actingAs($studentUser)
            ->post(route('fees.payments.receipt.store', $payment), [
                'receipt' => UploadedFile::fake()->create('transfer.pdf', 50, 'application/pdf'),
                'bank_reference' => 'BANK-REF-100',
            ])
            ->assertRedirect(route('fees.payments.show', $payment));
        $payment->refresh();
        Storage::disk('local')->assertExists($payment->receipt_path);
        $this->assertDatabaseHas('fee_payments', [
            'id' => $payment->id,
            'status' => 'pending',
            'provider' => 'bank_transfer',
            'bank_reference' => 'BANK-REF-100',
        ]);

        $this->actingAs($studentUser)
            ->post(route('fees.payments.review', $payment), ['decision' => 'approve'])
            ->assertForbidden();
        $this->actingAs($this->admin)
            ->get(route('fees.index'))
            ->assertOk()
            ->assertSeeText('Approve')
            ->assertSee(route('fees.payments.receipt', $payment), false);
        $this->get(route('fees.payments.receipt', $payment))->assertOk();
        $this->post(route('fees.payments.review', $payment), ['decision' => 'approve'])
            ->assertRedirect(route('fees.index'));

        $this->assertDatabaseHas('fee_payments', [
            'id' => $payment->id,
            'provider' => 'bank_transfer',
            'status' => 'paid',
            'reviewed_by' => $this->admin->id,
        ]);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertNotNull($payment->fresh()->reviewed_at);
    }

    public function test_finance_rejection_requires_a_note_and_does_not_mark_invoice_paid(): void
    {
        Storage::fake('local');
        $studentRole = $this->createRole('Receipt Student', 'receipt-student');
        $this->grantPermissions($studentRole, ['finance.view']);
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $student = $this->createStudent('STU6002', 'Receipt Student', $studentUser);
        $invoice = FeeInvoice::create([
            'student_id' => $student->id,
            'created_by' => $this->admin->id,
            'description' => 'Test semester fee',
            'amount' => 2500,
            'currency' => 'LKR',
        ]);

        $this->actingAs($studentUser)->post(route('fees.checkout', $invoice))->assertOk();
        $payment = FeePayment::firstOrFail();
        $this->post(route('fees.payments.receipt.store', $payment), [
            'receipt' => UploadedFile::fake()->create('transfer.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('fees.payments.show', $payment));

        $this->actingAs($this->admin)
            ->from(route('fees.index'))
            ->post(route('fees.payments.review', $payment), ['decision' => 'reject'])
            ->assertRedirect(route('fees.index'))
            ->assertSessionHasErrors('review_note');
        $this->post(route('fees.payments.review', $payment), [
            'decision' => 'reject',
            'review_note' => 'Receipt amount is not readable.',
        ])->assertRedirect(route('fees.index'));

        $this->assertDatabaseHas('fee_payments', [
            'id' => $payment->id,
            'status' => 'failed',
            'review_note' => 'Receipt amount is not readable.',
            'paid_at' => null,
        ]);
    }

    public function test_students_only_see_announcements_addressed_to_them_and_can_mark_them_read(): void
    {
        $studentRole = $this->createRole('Announcement Student', 'announcement-student');
        $this->grantPermissions($studentRole, ['notifications.view']);
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->roles()->attach($studentRole->id);
        $this->createStudent('STU7001', 'Announcement Student', $studentUser);

        $otherRole = $this->createRole('Other Announcement Student', 'other-announcement-student');
        $this->grantPermissions($otherRole, ['notifications.view']);
        $otherUser = User::factory()->create(['status' => 'active']);
        $otherUser->roles()->attach($otherRole->id);
        Announcement::create([
            'created_by' => $this->admin->id,
            'target_user_id' => $studentUser->id,
            'title' => 'Student-specific update',
            'body' => 'A private academic notice.',
            'audience' => 'individual',
            'published_at' => now(),
        ]);

        $this->actingAs($studentUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Student-specific update');

        $announcement = Announcement::firstOrFail();
        $this->post(route('notifications.read', $announcement))->assertRedirect();
        $this->assertDatabaseHas('announcement_reads', [
            'announcement_id' => $announcement->id,
            'user_id' => $studentUser->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSeeText('Student-specific update');
    }

    public function test_reports_show_and_export_only_active_enrollments(): void
    {
        $program = $this->createProgram();
        $course = Course::create([
            'code' => 'RPT101',
            'name' => 'Reporting Fundamentals',
            'credits' => 3,
            'status' => 'active',
        ]);
        $course->degreePrograms()->attach($program->id);
        $offering = CourseOffering::create([
            'course_id' => $course->id,
            'degree_program_id' => $program->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'open',
        ]);
        $student = $this->createStudent('STU8001', '=Private Student', null);
        Enrollment::create([
            'student_id' => $student->id,
            'course_offering_id' => $offering->id,
            'status' => 'enrolled',
        ]);

        $this->actingAs($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSeeText('=Private Student')
            ->assertSeeText('Reporting Fundamentals');

        $response = $this->actingAs($this->admin)
            ->get(route('reports.export', ['type' => 'enrollments']))
            ->assertOk()
            ->assertDownload();

        $this->assertStringContainsString("'=Private Student", $response->streamedContent());
        $this->assertSame(1, Enrollment::where('status', 'enrolled')->count());
    }

    public function test_admin_dashboard_shows_live_overview_and_recent_students(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), [
            'dashboard.view',
            'students.view',
            'students.create',
            'students.update',
        ]);
        $this->createProgram('DASH', 'Dashboard');
        $this->createStudent('STU9001', 'Recent Dashboard Student');

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('class="sidebar-brand-link" href="'.route('dashboard').'"', false)
            ->assertSee('id="dashboardPageSearch"', false)
            ->assertSee('placeholder="Search pages (e.g. Student Account Approvals)"', false)
            ->assertSee('assets/js/shared/page-search.js', false)
            ->assertSee('href="'.route('student-accounts.pending').'"', false)
            ->assertSeeText('Student Enrollment Trend')
            ->assertSeeText('Recent Student Registrations')
            ->assertSeeText('Recent Dashboard Student')
            ->assertSeeText('STU9001')
            ->assertSeeText('Departments')
            ->assertSeeText('Degree Programs')
            ->assertSeeText('Quick Actions')
            ->assertSeeText('Student Account Overview');
    }

    public function test_staff_sidebar_hides_admin_only_student_dashboard_link(): void
    {
        $lecturerRole = $this->createRole('Lecturer', 'lecturer');
        $this->grantPermissions($lecturerRole, [
            'dashboard.view',
            'students.view',
            'course_offerings.view',
        ]);
        $lecturer = User::factory()->create(['status' => 'active']);
        $lecturer->roles()->attach($lecturerRole->getKey());

        $this->actingAs($lecturer)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('course-offerings.index').'"', false)
            ->assertDontSee('href="'.route('dashboard').'#students"', false)
            ->assertDontSeeText('All Students')
            ->assertDontSeeText('Student Account Approvals');
    }

    public function test_dashboard_student_search_returns_to_filtered_results(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), [
            'dashboard.view',
            'students.view',
        ]);
        $this->createStudent('STU9010', 'Isuru Herath');
        $this->createStudent('STU9011', 'Other Student');

        $response = $this->actingAs($this->admin)
            ->get(route('dashboard', ['search' => 'Isuru Herath']))
            ->assertOk()
            ->assertSee('action="'.route('dashboard').'#students"', false);

        $this->assertSame(
            1,
            preg_match('/<section class="student-section" id="students">(.*?)<\/section>/s', $response->getContent(), $studentSection)
        );
        $this->assertStringContainsString('STU9010', $studentSection[1]);
        $this->assertStringNotContainsString('STU9011', $studentSection[1]);
    }

    public function test_legacy_academic_pages_use_the_shared_dashboard_layout(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), [
            'faculties.view',
            'departments.view',
            'programs.view',
        ]);

        foreach (['faculties.index', 'departments.index', 'degree-programs.index'] as $routeName) {
            $this->actingAs($this->admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('module-dashboard-layout', false)
                ->assertSee('assets/js/shared/navigation.js', false);
        }
    }

    public function test_faculty_code_must_be_unique_but_existing_code_can_be_kept_when_editing(): void
    {
        $this->grantPermissions($this->admin->roles()->firstOrFail(), [
            'faculties.view',
            'faculties.manage',
        ]);
        $faculty = Faculty::create([
            'name' => 'Faculty of Computing',
            'code' => 'FOC',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->post(route('faculties.store'), [
                'name' => 'Another Faculty',
                'code' => 'FOC',
                'status' => 'active',
            ])
            ->assertSessionHasErrors([
                'code' => 'This faculty code is already in use. Edit the existing faculty or choose a different code.',
            ]);

        $this->actingAs($this->admin)
            ->put(route('faculties.update', $faculty), [
                'name' => 'Computing Faculty',
                'code' => 'FOC',
                'status' => 'active',
            ])
            ->assertRedirect(route('faculties.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('faculties', [
            'id' => $faculty->id,
            'name' => 'Computing Faculty',
            'code' => 'FOC',
        ]);
    }

    private function createProgram(string $code = 'SCI', string $name = 'Science'): DegreeProgram
    {
        $faculty = Faculty::create([
            'name' => "{$name} Faculty",
            'code' => "{$code}F",
            'status' => 'active',
        ]);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'name' => "{$name} Department",
            'code' => "{$code}D",
            'status' => 'active',
        ]);

        return DegreeProgram::create([
            'department_id' => $department->id,
            'name' => "{$name} Degree",
            'code' => $code,
            'duration_years' => 4,
            'status' => 'active',
        ]);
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

    private function createStudent(string $regNo, string $name, ?User $user = null): Student
    {
        $student = new Student;
        $student->forceFill([
            'user_id' => $user?->id,
            'reg_no' => $regNo,
            'name' => $name,
            'Address' => 'Campus',
            'dob' => '2005-01-01',
            'Age' => 21,
            'status' => 'active',
        ])->save();

        return $student;
    }

    private function grantPermissions(Role $role, array $slugs): void
    {
        foreach ($slugs as $slug) {
            $permission = Permission::where('slug', $slug)->first();
            if (! $permission) {
                $permission = new Permission;
                $permission->forceFill(['name' => $slug, 'slug' => $slug])->save();
            }

            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }
}
