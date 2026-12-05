<?php

use Illuminate\Support\Facades\Route;

// Home — defined here (worker 5) so the app boots even before worker 1's routes exist.
Route::get('/', function () {
    $featuredCourses = collect();
    $categories = collect();

    if (class_exists(\App\Models\Course::class) && \Illuminate\Support\Facades\Schema::hasTable('courses')) {
        $featuredCourses = \App\Models\Course::where('is_published', true)
            ->where('is_featured', true)
            ->with(['category', 'instructor'])
            ->latest()
            ->take(6)
            ->get();
    }

    if (class_exists(\App\Models\CourseCategory::class) && \Illuminate\Support\Facades\Schema::hasTable('course_categories')) {
        $categories = \App\Models\CourseCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    return view('home', compact('featuredCourses', 'categories'));
})->name('lms.home');

// Each route file is required only if it exists, so the app boots
// even while another worker's file is still being written.
$routeFiles = ['auth', 'admin', 'instructor', 'courses', 'enroll', 'learn', 'certificates'];

foreach ($routeFiles as $file) {
    $path = __DIR__ . '/' . $file . '.php';

    if (file_exists($path)) {
        require $path;
    }
}
