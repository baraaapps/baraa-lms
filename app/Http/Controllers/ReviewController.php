<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Store a review. Only students enrolled in the course may review it,
     * and each student has at most one review per course — submitting again
     * updates the existing review instead of creating a second one.
     */
    public function store(Request $request, Course $course)
    {
        $user = $request->user();

        $enrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();

        if (! $enrolled) {
            abort(403, 'يجب أن تكون مسجلاً في الدورة لتقييمها.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        Review::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['rating' => $validated['rating'], 'body' => $validated['body'] ?? null]
        );

        return redirect()->back()->with('success', 'تم حفظ تقييمك، شكراً لك.');
    }
}
