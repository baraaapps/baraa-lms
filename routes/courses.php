<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\Instructor\CourseManageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Course routes (worker 1)
|--------------------------------------------------------------------------
| Public catalog + instructor course management + admin course list.
| This file is required from routes/web.php by worker 5.
| It only registers routes — no side effects.
*/

// Public catalog
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');
Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('courses.category');
Route::get('/search', [CourseController::class, 'search'])->name('courses.search');

// Instructor course management
Route::middleware(['auth', 'role:instructor'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::get('/courses', [CourseManageController::class, 'index'])->name('courses');
    Route::get('/courses/create', [CourseManageController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CourseManageController::class, 'store'])->name('courses.store');
    Route::get('/courses/{course}/edit', [CourseManageController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [CourseManageController::class, 'update'])->name('courses.update');
    Route::get('/courses/{course}/sections', [CourseManageController::class, 'sections'])->name('sections');
    Route::post('/courses/{course}/sections', [CourseManageController::class, 'storeSection'])->name('sections.store');
    Route::post('/sections/{section}/lessons', [CourseManageController::class, 'storeLesson'])->name('lessons.store');
});

// Admin course list + publish toggle
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses');
    Route::post('/courses/{course}/toggle-publish', [AdminCourseController::class, 'togglePublish'])->name('courses.toggle-publish');
});
