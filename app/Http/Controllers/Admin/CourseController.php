<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::with(['category', 'instructor'])
            ->latest()
            ->paginate(15);

        return view('admin.courses.index', compact('courses'));
    }

    public function togglePublish(Course $course): RedirectResponse
    {
        $course->is_published = ! $course->is_published;
        $course->save();

        return back()->with(
            'success',
            $course->is_published
                ? 'تم نشر الدورة «'.$course->title.'» وهي الآن ظاهرة للطلاب.'
                : 'تم إلغاء نشر الدورة «'.$course->title.'» وإخفاؤها عن الطلاب.'
        );
    }
}
