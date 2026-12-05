<?php

namespace App\Http\Middleware;

use App\Models\Lesson;
use App\Services\EnrollmentService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureEnrolled
{
    public function __construct(protected EnrollmentService $enrollments) {}

    /**
     * Allow access to a paid lesson when: the user is enrolled,
     * OR the lesson is a free preview, OR the user is the course
     * instructor, OR the user is an admin. Otherwise redirect to
     * the course page with an error.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $lesson = $request->route('lesson');

        if ($lesson instanceof Lesson) {
            // Already resolved by route-model binding.
        } elseif ($lesson !== null) {
            $lesson = Lesson::find($lesson);
        }

        // No lesson in this route: nothing to guard.
        if ($lesson === null) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            return redirect()->guest('/login');
        }

        if ($this->enrollments->canAccessLesson($user, $lesson)) {
            return $next($request);
        }

        $course = $lesson->section?->course;
        $message = 'هذه الدورة مدفوعة — سجّل فيها أولاً لمشاهدة هذا الدرس.';

        if ($course !== null && Route::has('courses.show')) {
            return redirect()->route('courses.show', ['slug' => $course->slug])->with('error', $message);
        }

        if ($course !== null) {
            return redirect('/courses/'.$course->slug)->with('error', $message);
        }

        return redirect('/')->with('error', $message);
    }
}
