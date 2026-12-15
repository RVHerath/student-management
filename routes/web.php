<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // The login endpoint redirects authenticated users to the correct role portal.
    return redirect()->route('admin.login');
});

Route::middleware(['auth', 'active', 'prevent.back'])->group(function () {
    // Admin and academic staff dashboard. The student directory requires both permissions.
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])
        ->middleware(['permission:dashboard.view', 'permission:students.view'])
        ->name('dashboard');

    // Student-only portal; it shows only the authenticated student's own profile.
    Route::get('/student/dashboard', [DashboardController::class, 'studentDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('student.dashboard');

    // Staff landing page; scoped academic dashboards will be added with department/course modules.
    Route::get('/staff/dashboard', [DashboardController::class, 'staffDashboard'])
        ->middleware('permission:dashboard.view')
        ->name('staff.dashboard');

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

// Authentication is intentionally available outside the protected route group.
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/login', [AuthController::class, 'authenticate'])
    ->name('admin.authenticate');
