<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Lesson;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    /** Ask a question on a lesson. */
    public function ask(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Question::create([
            'lesson_id' => $lesson->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return redirect()->back()->with('success', 'تم إرسال سؤالك.');
    }

    /** Answer a question. Answers from the course instructor (or an admin/instructor) are flagged. */
    public function answer(Request $request, Question $question)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $course = $question->lesson->section->course ?? null;

        $isInstructor = false;

        if ($course !== null && $user->id === $course->instructor_id) {
            $isInstructor = true;
        } elseif (method_exists($user, 'isInstructor') && $user->isInstructor()) {
            $isInstructor = true;
        } elseif (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            $isInstructor = true;
        }

        Answer::create([
            'question_id' => $question->id,
            'user_id' => $user->id,
            'body' => $validated['body'],
            'is_instructor' => $isInstructor,
        ]);

        return redirect()->back()->with('success', 'تم إرسال إجابتك.');
    }
}
