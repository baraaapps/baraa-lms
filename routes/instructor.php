<?php

use App\Http\Controllers\InstructorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:instructor'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::get('/', [InstructorController::class, 'dashboard'])->name('dashboard');
    Route::get('/students', [InstructorController::class, 'students'])->name('students');
    Route::get('/earnings', [InstructorController::class, 'earnings'])->name('earnings');
});
