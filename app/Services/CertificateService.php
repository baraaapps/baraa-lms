<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * A student is eligible when every lesson of the course is complete
     * AND the final quiz (quiz flagged is_final on the course) is passed.
     * When the course has no final quiz, completing all lessons is enough.
     * A course with no lessons at all is never eligible.
     */
    public function eligible(User $user, Course $course): bool
    {
        $lessonIds = $this->lessonIdsOf($course);

        if ($lessonIds->isEmpty()) {
            return false;
        }

        $completed = LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->count();

        if ($completed < $lessonIds->count()) {
            return false;
        }

        $finalQuiz = Quiz::where('course_id', $course->id)
            ->where('is_final', true)
            ->first();

        if ($finalQuiz === null) {
            return true;
        }

        return QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $finalQuiz->id)
            ->where('passed', true)
            ->exists();
    }

    /**
     * Issue a certificate. Returns the existing one when already issued,
     * null when the student is not eligible yet.
     */
    public function issue(User $user, Course $course): ?Certificate
    {
        $existing = Certificate::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        if (! $this->eligible($user, $course)) {
            return null;
        }

        return Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'code' => $this->generateCode(),
            'issued_at' => now(),
        ]);
    }

    /** Look a certificate up by its public verification code. */
    public function verify(string $code): ?Certificate
    {
        return Certificate::where('code', strtoupper(trim($code)))->first();
    }

    /** Code format: BARAA-CERT-XXXX-XXXX (8 random alnum uppercase). */
    public function generateCode(): string
    {
        do {
            $code = 'BARAA-CERT-'
                . strtoupper(Str::random(4)) . '-'
                . strtoupper(Str::random(4));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }

    /** All lesson ids of a course, resolved through its sections. */
    protected function lessonIdsOf(Course $course)
    {
        $sectionIds = CourseSection::where('course_id', $course->id)->pluck('id');

        return Lesson::whereIn('section_id', $sectionIds)->pluck('id');
    }
}
