<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\User;
use Illuminate\Support\Collection;

class ProgressService
{
    /**
     * Mark a lesson complete. Idempotent — a second call returns the existing row.
     */
    public function completeLesson(User $user, Lesson $lesson): LessonCompletion
    {
        return LessonCompletion::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()]
        );
    }

    /**
     * Completed lessons / total lessons × 100, rounded to 1 decimal. 0 when no lessons.
     */
    public function progressPercent(User $user, Course $course): float
    {
        $lessons = $this->orderedLessons($course);
        $total = $lessons->count();

        if ($total === 0) {
            return 0.0;
        }

        $completed = LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->count();

        return round($completed / $total * 100, 1);
    }

    /**
     * First incomplete lesson in order, or the first lesson when none are completed.
     * Null when the course has no lessons.
     */
    public function resumeLesson(User $user, Course $course): ?Lesson
    {
        $lessons = $this->orderedLessons($course);

        if ($lessons->isEmpty()) {
            return null;
        }

        $completedIds = LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->pluck('lesson_id')
            ->all();

        return $lessons->first(fn (Lesson $lesson) => ! in_array($lesson->id, $completedIds, true))
            ?? $lessons->first();
    }

    public function isCourseComplete(User $user, Course $course): bool
    {
        $lessons = $this->orderedLessons($course);

        if ($lessons->isEmpty()) {
            return false;
        }

        $completed = LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->count();

        return $completed >= $lessons->count();
    }

    /**
     * All lessons of the course, ordered by section sort_order then lesson sort_order.
     */
    public function orderedLessons(Course $course): Collection
    {
        $sections = $course->sections()->orderBy('sort_order')->get();

        $lessons = collect();

        foreach ($sections as $section) {
            $lessons = $lessons->merge(
                $section->lessons()->orderBy('sort_order')->get()
            );
        }

        return $lessons->values();
    }

    public function completedLessonIds(User $user, Course $course): array
    {
        $lessons = $this->orderedLessons($course);

        if ($lessons->isEmpty()) {
            return [];
        }

        return LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->pluck('lesson_id')
            ->all();
    }
}
