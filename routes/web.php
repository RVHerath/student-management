
<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseOfferingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DegreeProgramController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\LearningResourceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentSelfRegistrationController;
use App\Http\Controllers\TimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('email.verify');
Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::get('/learning-resources/{learningResource}/preview', [LearningResourceController::class, 'preview'])
    ->middleware(['auth', 'active', 'verified', 'password.changed', 'prevent.back'])
    ->name('learning-resources.preview');

Route::middleware('guest')->group(function () {
    Route::get('/student-register', [StudentSelfRegistrationController::class, 'create'])
        ->name('student.self-register.create');
    Route::post('/student-register', [StudentSelfRegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('student.self-register.store');
});

// Protected routes.
Route::middleware(['auth', 'active', 'verified', 'password.changed', 'prevent.back'])->group(function () {

    Route::get('/change-password', [PasswordChangeController::class, 'edit'])
        ->name('password.change');
    Route::put('/change-password', [PasswordChangeController::class, 'update'])
        ->name('password.change.update');

    // Profile routes.
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('permission:profile.view')
        ->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->middleware('permission:profile.update')
        ->name('profile.update');

    // Dashboard routes.
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])
        ->middleware(['permission:dashboard.view', 'permission:students.view'])
        ->name('dashboard');

    Route::get('/dashboard/students/export', [DashboardController::class, 'exportStudents'])
        ->middleware('permission:reports.export')
        ->name('dashboard.students.export');

    Route::get('/student/dashboard', [DashboardController::class, 'studentDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('student.dashboard');

    Route::get('/staff/dashboard', [DashboardController::class, 'staffDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('staff.dashboard');

    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/roles', [RoleManagementController::class, 'index'])
            ->name('roles.index');

        Route::get('/roles/{role}/permissions', [RoleManagementController::class, 'editPermissions'])
            ->middleware(['permission:roles.manage', 'permission:permissions.view'])
            ->name('roles.permissions.edit');

        Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'updatePermissions'])
            ->middleware(['permission:roles.manage', 'permission:permissions.manage'])
            ->name('roles.permissions.update');
    });

    Route::middleware('permission:courses.view')->group(function () {
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');

        Route::middleware('permission:courses.manage')->group(function () {
            Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
            Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
            Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
            Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        });
    });

    Route::middleware('permission:course_offerings.view')->group(function () {
        Route::get('/course-offerings', [CourseOfferingController::class, 'index'])
            ->name('course-offerings.index');

        Route::middleware('permission:course_offerings.manage')->group(function () {
            Route::get('/course-offerings/create', [CourseOfferingController::class, 'create'])
                ->name('course-offerings.create');
            Route::post('/course-offerings', [CourseOfferingController::class, 'store'])
                ->name('course-offerings.store');
            Route::get('/course-offerings/{courseOffering}/edit', [CourseOfferingController::class, 'edit'])
                ->name('course-offerings.edit');
            Route::put('/course-offerings/{courseOffering}', [CourseOfferingController::class, 'update'])
                ->name('course-offerings.update');
        });
    });

    Route::middleware('permission:enrollments.view')->group(function () {
        Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');

        Route::middleware('permission:enrollments.manage')->group(function () {
            Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
            Route::put('/enrollments/{enrollment}', [EnrollmentController::class, 'update'])
                ->name('enrollments.update');
        });
    });

    Route::middleware('permission:attendance.view')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/sessions/{attendanceSession}', [AttendanceController::class, 'show'])
            ->name('attendance.sessions.show');

        Route::middleware('permission:attendance.mark')->group(function () {
            Route::post('/attendance/sessions', [AttendanceController::class, 'store'])
                ->name('attendance.sessions.store');
            Route::put('/attendance/sessions/{attendanceSession}', [AttendanceController::class, 'update'])
                ->name('attendance.sessions.update');
        });
    });

    Route::middleware('permission:quizzes.view')->group(function () {
        Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/create', [QuizController::class, 'create'])
            ->middleware('permission:quizzes.manage')
            ->name('quizzes.create');
        Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('/quizzes/{quiz}/attempts', [QuizController::class, 'startAttempt'])
            ->name('quizzes.attempts.store');
        Route::get('/quiz-attempts/{quizAttempt}', [QuizController::class, 'showAttempt'])
            ->name('quiz-attempts.show');
        Route::post('/quiz-attempts/{quizAttempt}/submit', [QuizController::class, 'submitAttempt'])
            ->name('quiz-attempts.submit');

        Route::middleware('permission:quizzes.manage')->group(function () {
            Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
            Route::post('/quizzes/{quiz}/publish', [QuizController::class, 'publish'])
                ->name('quizzes.publish');
            Route::post('/quizzes/{quiz}/publish-results', [QuizController::class, 'publishResults'])
                ->name('quizzes.results.publish');
            Route::post('/quiz-attempts/{quizAttempt}/grade', [QuizController::class, 'gradeAttempt'])
                ->name('quiz-attempts.grade');
        });
    });

    Route::middleware('permission:resources.view')->group(function () {
        Route::get('/learning-resources', [LearningResourceController::class, 'index'])
            ->name('learning-resources.index');
        Route::get('/learning-resources/{learningResource}/file', [LearningResourceController::class, 'file'])
            ->name('learning-resources.file');

        Route::middleware('permission:resources.manage')->group(function () {
            Route::get('/learning-resources/create', [LearningResourceController::class, 'create'])
                ->name('learning-resources.create');
            Route::post('/learning-resources', [LearningResourceController::class, 'store'])
                ->name('learning-resources.store');
            Route::post('/learning-resources/{learningResource}/publish', [LearningResourceController::class, 'publish'])
                ->name('learning-resources.publish');
        });
    });

    Route::middleware('permission:examinations.view')->group(function () {
        Route::get('/examinations', [ExaminationController::class, 'index'])
            ->name('examinations.index');
        Route::get('/examinations/create', [ExaminationController::class, 'create'])
            ->middleware('permission:examinations.manage')
            ->name('examinations.create');
        Route::post('/examinations', [ExaminationController::class, 'store'])
            ->middleware('permission:examinations.manage')
            ->name('examinations.store');
        Route::get('/examinations/{examination}', [ExaminationController::class, 'show'])
            ->name('examinations.show');
        Route::put('/examinations/{examination}/results', [ExaminationController::class, 'storeResults'])
            ->middleware('permission:results.enter')
            ->name('examinations.results.store');
        Route::post('/examinations/{examination}/publish-results', [ExaminationController::class, 'publishResults'])
            ->middleware('permission:results.publish')
            ->name('examinations.results.publish');
    });

    Route::middleware('permission:timetable.view')->group(function () {
        Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('/timetable/create', [TimetableController::class, 'create'])
            ->middleware('permission:timetable.manage')
            ->name('timetable.create');
        Route::post('/timetable', [TimetableController::class, 'store'])
            ->middleware('permission:timetable.manage')
            ->name('timetable.store');
    });

    Route::middleware('permission:finance.view')->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
        Route::post('/fees/{feeInvoice}/checkout', [FeeController::class, 'checkout'])
            ->name('fees.checkout');
        Route::get('/fees/payments/{payment}', [FeeController::class, 'showPayment'])
            ->name('fees.payments.show');
        Route::get('/fees/payments/{payment}/receipt', [FeeController::class, 'downloadReceipt'])
            ->name('fees.payments.receipt');
        Route::post('/fees/payments/{payment}/receipt', [FeeController::class, 'uploadReceipt'])
            ->name('fees.payments.receipt.store');
        Route::post('/fees/payments/{payment}/review', [FeeController::class, 'reviewReceipt'])
            ->middleware('permission:finance.manage')
            ->name('fees.payments.review');

        Route::post('/fees', [FeeController::class, 'storeInvoice'])
            ->middleware('permission:finance.manage')
            ->name('fees.store');
    });

    Route::middleware('permission:notifications.view')->group(function () {
        Route::get('/notifications', [AnnouncementController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{announcement}/read', [AnnouncementController::class, 'markRead'])
            ->name('notifications.read');
        Route::get('/notifications/{announcement}/attachment', [AnnouncementController::class, 'attachment'])
            ->name('notifications.attachment');
        Route::post('/notifications', [AnnouncementController::class, 'store'])
            ->middleware('permission:notifications.manage')
            ->name('notifications.store');
    });

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])
            ->middleware('permission:reports.export')
            ->name('reports.export');
    });

    // Faculty Management Routes.
    Route::middleware('permission:faculties.view')->group(function () {

        Route::get('/faculties', [FacultyController::class, 'index'])
            ->name('faculties.index');

        Route::middleware('permission:faculties.manage')->group(function () {

            Route::get('/faculties/create', [FacultyController::class, 'create'])
                ->name('faculties.create');
            Route::get('/faculties/export', [FacultyController::class, 'export'])
                ->name('faculties.export');

            Route::post('/faculties', [FacultyController::class, 'store'])
                ->name('faculties.store');

            Route::get('/faculties/{faculty}/edit', [FacultyController::class, 'edit'])
                ->name('faculties.edit');

            Route::put('/faculties/{faculty}', [FacultyController::class, 'update'])
                ->name('faculties.update');
            Route::patch('/faculties/{faculty}/status', [FacultyController::class, 'toggleStatus'])
                ->name('faculties.toggle-status');
            Route::delete('/faculties/{faculty}', [FacultyController::class, 'destroy'])
                ->name('faculties.destroy');
        });

        Route::get('/faculties/{faculty}', [FacultyController::class, 'show'])
            ->name('faculties.show');
    });
    // Department Management Routes.
    Route::middleware('permission:departments.view')->group(function () {

        Route::get('/departments', [DepartmentController::class, 'index'])
            ->name('departments.index');

        Route::middleware('permission:departments.manage')->group(function () {

            Route::get('/departments/create', [DepartmentController::class, 'create'])
                ->name('departments.create');

            Route::post('/departments', [DepartmentController::class, 'store'])
                ->name('departments.store');

            Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])
                ->name('departments.edit');

            Route::put('/departments/{department}', [DepartmentController::class, 'update'])
                ->name('departments.update');

        });

    });

    // Degree Program Management Routes.
    Route::middleware('permission:programs.view')->group(function () {

        Route::get('/degree-programs', [DegreeProgramController::class, 'index'])
            ->name('degree-programs.index');

        Route::middleware('permission:programs.manage')->group(function () {

            Route::get('/degree-programs/create', [DegreeProgramController::class, 'create'])
                ->name('degree-programs.create');

            Route::post('/degree-programs', [DegreeProgramController::class, 'store'])
                ->name('degree-programs.store');

            Route::get('/degree-programs/{degreeProgram}/edit', [DegreeProgramController::class, 'edit'])
                ->name('degree-programs.edit');

            Route::put('/degree-programs/{degreeProgram}', [DegreeProgramController::class, 'update'])
                ->name('degree-programs.update');

        });

    });

    // Student registration and management.
    Route::get('/student-accounts/pending', [StudentController::class, 'pendingAccounts'])
        ->middleware('permission:students.update')
        ->name('student-accounts.pending');

    Route::post('/student-accounts/{student}/activate', [StudentController::class, 'activateAccount'])
        ->middleware('permission:students.update')
        ->name('student-accounts.activate');

    Route::post('/student-accounts/{student}/approval-email', [StudentController::class, 'resendApprovalEmail'])
        ->middleware(['permission:students.update', 'throttle:6,1'])
        ->name('student-accounts.approval-email');

    Route::get('/register-student', [StudentController::class, 'create'])
        ->middleware('permission:students.create')
        ->name('student.register');

    Route::post('/register-student', [StudentController::class, 'store'])
        ->middleware('permission:students.create')
        ->name('student.store');

    Route::get('/edit-student/{id}', [StudentController::class, 'edit'])
        ->middleware('permission:students.update')
        ->name('student.edit');

    Route::put('/update-student/{id}', [StudentController::class, 'update'])
        ->middleware('permission:students.update')
        ->name('student.update');

    Route::delete('/delete-student/{id}', [StudentController::class, 'withdraw'])
        ->middleware('permission:students.withdraw')
        ->name('student.delete');

    Route::middleware('permission:lecturers.manage')->group(function () {
        Route::get('/staff-accounts', [StaffAccountController::class, 'index'])
            ->name('staff-accounts.index');
        Route::get('/staff-accounts/create', [StaffAccountController::class, 'create'])
            ->name('staff-accounts.create');
        Route::post('/staff-accounts', [StaffAccountController::class, 'store'])
            ->name('staff-accounts.store');
        Route::post('/staff-accounts/{staff}/resend-setup-email', [StaffAccountController::class, 'resendSetupEmail'])
            ->middleware('throttle:6,1')
            ->name('staff-accounts.resend-setup-email');
        Route::put('/staff-accounts/{staff}/status', [StaffAccountController::class, 'updateStatus'])
            ->name('staff-accounts.status');
    });

    // General information pages.
    Route::get('/about', [PageController::class, 'about'])
        ->name('admin.about');

    Route::get('/contact', [PageController::class, 'contact'])
        ->name('admin.contact');

    // Logout.
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('admin.logout');
});

Route::middleware('guest')->group(function () {
    Route::view('/student/register', 'auth.student-registration-info')
        ->name('student.registration-info');
});

// Login routes.
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/login', [AuthController::class, 'authenticate'])
    ->middleware('throttle:6,1')
    ->name('admin.authenticate');

// Password reset routes.
Route::middleware('guest')->group(function () {

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});
