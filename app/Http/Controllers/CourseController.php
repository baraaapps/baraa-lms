<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::published()->with(['category', 'instructor']);

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('content', 'like', $term);
            });
        }

        $courses = $query->latest()->paginate(12)->withQueryString();
        $categories = CourseCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('courses.index', compact('courses', 'categories'));
    }

    public function show(string $slug)
    {
        $course = Course::published()
            ->with(['category', 'instructor', 'sections.lessons'])
            ->where('slug', $slug)
            ->firstOrFail();

        $reviews = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('reviews')) {
            $reviews = $course->reviews()->with('user')->latest()->get();
        }

        $related = Course::published()
            ->where('category_id', $course->category_id)
            ->where('id', '!=', $course->id)
            ->latest()
            ->take(3)
            ->get();

        return view('courses.show', compact('course', 'reviews', 'related'));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->string('q'));

        $courses = collect();
        if ($q !== '') {
            $term = '%'.$q.'%';
            $courses = Course::published()
                ->with(['category', 'instructor'])
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('content', 'like', $term);
                })
                ->latest()
                ->paginate(12)
                ->withQueryString();
        }

        return view('courses.search', ['courses' => $courses, 'q' => $q]);
    }
}
