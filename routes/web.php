
<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'active', 'prevent.back'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->middleware(['permission:dashboard.view', 'permission:students.view'])
        ->name('dashboard');

    // Student Registration
    Route::get('/register-student', function () {
        return view('register-student');
    })
        ->middleware('permission:students.create')
        ->name('student.register');

    Route::post('/register-student', [AdminController::class, 'storeStudent'])
        ->middleware('permission:students.create')
        ->name('student.store');

    // About and Contact
    Route::get('/about', [AdminController::class, 'about'])
        ->name('admin.about');

    Route::get('/contact', [AdminController::class, 'contact'])
        ->name('admin.contact');

    // Edit Student
    Route::get('/edit-student/{id}', [AdminController::class, 'editStudent'])
        ->middleware('permission:students.update')
        ->name('student.edit');

    Route::put('/update-student/{id}', [AdminController::class, 'updateStudent'])
        ->middleware('permission:students.update')
        ->name('student.update');

    // Delete / Withdraw Student
    Route::delete('/delete-student/{id}', [AdminController::class, 'deleteStudent'])
        ->middleware('permission:students.withdraw')
        ->name('student.delete');

    // Logout
    Route::post('/logout', [AdminController::class, 'logout'])
        ->name('admin.logout');
});

// Authentication
Route::get('/login', [AdminController::class, 'login'])
    ->name('admin.login');

Route::post('/login', [AdminController::class, 'authenticate'])
    ->name('admin.authenticate');
