<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'prevent.back'])->group(function () {

    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/register-student', function () {
        return view('register-student');
    })->name('student.register');

    Route::post('/register-student', [AdminController::class, 'storeStudent'])->name('student.store');

    Route::get('/about', [AdminController::class, 'about'])->name('admin.about');

    Route::get('/contact', [AdminController::class, 'contact'])->name('admin.contact');

    Route::get('/edit-student/{id}', [AdminController::class, 'editStudent'])->name('student.edit');

    Route::put('/update-student/{id}', [AdminController::class, 'updateStudent'])->name('student.update');

    Route::post('/logout', [AdminController::class, 'logout'])->name('admin.logout');

    Route::delete('/delete-student/{id}', [AdminController::class, 'deleteStudent'])
    ->name('student.delete');

});

Route::get('/login', [AdminController::class, 'login'])->name('admin.login');

Route::post('/login', [AdminController::class, 'authenticate'])->name('admin.authenticate');



