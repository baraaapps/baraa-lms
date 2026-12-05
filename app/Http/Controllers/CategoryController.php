<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;

class CategoryController extends Controller
{
    public function show(string $slug)
    {
        $category = CourseCategory::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $courses = Course::published()
            ->with(['category', 'instructor'])
            ->where('category_id', $category->id)
            ->latest()
            ->paginate(12);

        $categories = CourseCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('courses.category', compact('category', 'courses', 'categories'));
    }
}
