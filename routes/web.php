
<?php

use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DegreeProgramController;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Protected routes.
Route::middleware(['auth', 'active', 'prevent.back'])->group(function () {

    // Dashboard routes.
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])
        ->middleware(['permission:dashboard.view', 'permission:students.view'])
        ->name('dashboard');

    Route::get('/student/dashboard', [DashboardController::class, 'studentDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('student.dashboard');

    Route::get('/staff/dashboard', [DashboardController::class, 'staffDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('staff.dashboard');

    // Faculty Management Routes.
    Route::middleware('permission:faculties.view')->group(function () {

        Route::get('/faculties', [FacultyController::class, 'index'])
            ->name('faculties.index');

        Route::middleware('permission:faculties.manage')->group(function () {

            Route::get('/faculties/create', [FacultyController::class, 'create'])
                ->name('faculties.create');

            Route::post('/faculties', [FacultyController::class, 'store'])
                ->name('faculties.store');

            Route::get('/faculties/{faculty}/edit', [FacultyController::class, 'edit'])
                ->name('faculties.edit');

            Route::put('/faculties/{faculty}', [FacultyController::class, 'update'])
                ->name('faculties.update');
        });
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

    // General information pages.
    Route::get('/about', [PageController::class, 'about'])
        ->name('admin.about');

    Route::get('/contact', [PageController::class, 'contact'])
        ->name('admin.contact');

    // Logout.
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('admin.logout');
});

// Login routes.
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/login', [AuthController::class, 'authenticate'])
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
