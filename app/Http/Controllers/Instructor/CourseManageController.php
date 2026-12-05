<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use Illuminate\Http\Request;

class CourseManageController extends Controller
{
    /** Only the course owner (or an admin) may manage a course. */
    private function authorizeOwner(Course $course): void
    {
        $user = auth()->user();

        if ($course->instructor_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'هذه الدورة ليست من دوراتك.');
        }
    }

    public function index()
    {
        $courses = Course::where('instructor_id', auth()->id())
            ->with('category')
            ->latest()
            ->paginate(15);

        return view('instructor.courses.index', compact('courses'));
    }

    public function create()
    {
        $categories = CourseCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('instructor.courses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateCourse($request);

        $data['instructor_id'] = auth()->id();
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = false;

        $course = Course::create($data);

        return redirect()
            ->route('instructor.sections', $course)
            ->with('success', 'تم إنشاء الدورة «'.$course->title.'». أضف الآن الأقسام والدروس.');
    }

    public function edit(Course $course)
    {
        $this->authorizeOwner($course);

        $categories = CourseCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('instructor.courses.edit', compact('course', 'categories'));
    }

    public function update(Request $request, Course $course)
    {
        $this->authorizeOwner($course);

        $data = $this->validateCourse($request, $course);
        $data['is_published'] = $request->boolean('is_published');

        $course->update($data);

        return redirect()
            ->route('instructor.courses')
            ->with('success', 'تم حفظ تعديلات الدورة «'.$course->title.'».');
    }

    public function sections(Course $course)
    {
        $this->authorizeOwner($course);

        $course->load('sections.lessons');

        return view('instructor.courses.sections', compact('course'));
    }

    public function storeSection(Request $request, Course $course)
    {
        $this->authorizeOwner($course);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $data['sort_order'] = (int) $course->sections()->max('sort_order') + 1;

        $course->sections()->create($data);

        return back()->with('success', 'تمت إضافة القسم «'.$data['title'].'».');
    }

    public function storeLesson(Request $request, CourseSection $section)
    {
        $this->authorizeOwner($section->course);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:text,video,attachment',
            'content' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:0|max:10000',
            'is_free_preview' => 'nullable|boolean',
        ]);

        $data['sort_order'] = (int) $section->lessons()->max('sort_order') + 1;
        $data['is_free_preview'] = $request->boolean('is_free_preview');
        $data['duration_minutes'] = $data['duration_minutes'] ?? 0;

        $section->lessons()->create($data);

        return back()->with('success', 'تمت إضافة الدرس «'.$data['title'].'».');
    }

    private function validateCourse(Request $request, ?Course $course = null): array
    {
        $slugRule = 'required|string|max:255|alpha_dash|unique:courses,slug';
        if ($course) {
            $slugRule .= ','.$course->id;
        }

        return $request->validate([
            'title' => 'required|string|max:255',
            'slug' => $slugRule,
            'category_id' => 'required|exists:course_categories,id',
            'description' => 'required|string',
            'content' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:9999999999.99',
            'level' => 'required|in:beginner,intermediate,advanced',
            'language' => 'nullable|string|max:50',
            'duration_hours' => 'nullable|integer|min:0|max:10000',
            'image' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
        ]);
    }
}
