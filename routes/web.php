<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AdminController::class,'dashboard'])->name('admin.dashboard');
Route::get('login',[AdminController::class,'login'])->name('admin.login');
Route::get('about',[AdminController::class,'about'])->name('admin.about');
Route::get('contact',[AdminController::class,'contact'])->name('admin.contact');



