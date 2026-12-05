<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearnController extends Controller
{
    public function __construct(protected ProgressService $progress) {}

    /**
     * Lesson player page. $lesson is optional — defaults to the resume lesson.
     */
    public function show(Course $course, ?Lesson $lesson = null): View|RedirectResponse
    {
        $user = auth()->user();

        $lessons = $this->progress->orderedLessons($course);

        if ($lessons->isEmpty()) {
            abort(404, 'لا توجد دروس في هذه الدورة بعد.');
        }

        if ($lesson === null) {
            $lesson = $this->progress->resumeLesson($user, $course) ?? $lessons->first();
        }

        // The lesson must belong to this course.
        if ($lesson->section->course_id !== $course->id) {
            abort(404);
        }

        if (! $this->canAccessLesson($user, $lesson)) {
            return $this->denyAccess($course);
        }

        $course->load(['sections.lessons.quiz']);

        $completedIds = $this->progress->completedLessonIds($user, $course);
        $progressPercent = $this->progress->progressPercent($user, $course);

        $index = $lessons->search(fn (Lesson $l) => $l->id === $lesson->id);
        $previous = $index > 0 ? $lessons[$index - 1] : null;
        $next = $index !== false && $index < $lessons->count() - 1 ? $lessons[$index + 1] : null;

        $lesson->load('quiz');

        $finalQuiz = \App\Models\Quiz::where('course_id', $course->id)
            ->where('is_final', true)
            ->first();

        return view('learn.show', [
            'course' => $course,
            'lesson' => $lesson,
            'lessons' => $lessons,
            'completedIds' => $completedIds,
            'progressPercent' => $progressPercent,
            'previousLesson' => $previous,
            'nextLesson' => $next,
            'isComplete' => in_array($lesson->id, $completedIds, true),
            'finalQuiz' => $finalQuiz,
        ]);
    }

    /**
     * Mark a lesson complete, then continue to the next lesson when there is one.
     */
    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();

        if (! $this->canAccessLesson($user, $lesson)) {
            return $this->denyAccess($lesson->section->course);
        }

        $this->progress->completeLesson($user, $lesson);

        $course = $lesson->section->course;
        $lessons = $this->progress->orderedLessons($course);
        $index = $lessons->search(fn (Lesson $l) => $l->id === $lesson->id);
        $next = $index !== false && $index < $lessons->count() - 1 ? $lessons[$index + 1] : null;

        if ($next) {
            return redirect()
                ->route('learn.show', ['course' => $course->id, 'lesson' => $next->id])
                ->with('success', 'تم إكمال الدرس بنجاح.');
        }

        return redirect()
            ->route('learn.show', ['course' => $course->id, 'lesson' => $lesson->id])
            ->with('success', 'تم إكمال الدرس بنجاح. أكملت جميع دروس الدورة!');
    }

    /**
     * Access rule (mirrors EnrollmentService::canAccessLesson — worker 2 owns the
     * `enrolled` middleware; until it exists this controller-side guard is the
     * enforcement point): free preview OR enrolled OR course instructor OR admin.
     */
    public function canAccessLesson(User $user, Lesson $lesson): bool
    {
        if ($lesson->is_free_preview) {
            return true;
        }

        $course = $lesson->section->course;

        if ((int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        if (($user->role ?? null) === 'admin') {
            return true;
        }

        if (class_exists(Enrollment::class)) {
            return Enrollment::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->whereIn('status', ['active', 'completed'])
                ->exists();
        }

        return false;
    }

    protected function denyAccess(Course $course): RedirectResponse
    {
        if (\Illuminate\Support\Facades\Route::has('courses.show')) {
            return redirect()
                ->route('courses.show', $course->slug ?? $course->id)
                ->with('error', 'يجب الاشتراك في الدورة أولاً للوصول إلى هذا الدرس.');
        }

        return redirect('/')
            ->with('error', 'يجب الاشتراك في الدورة أولاً للوصول إلى هذا الدرس.');
    }
}
