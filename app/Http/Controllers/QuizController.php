<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function __construct(protected QuizService $quizzes) {}

    public function show(Quiz $quiz): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $this->canAccessQuiz($user, $quiz)) {
            return $this->denyAccess($quiz);
        }

        $quiz->load(['questions', 'course']);

        $attempts = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->latest()
            ->get();

        return view('quizzes.show', [
            'quiz' => $quiz,
            'questions' => $quiz->questions,
            'attempts' => $attempts,
            'hasPassed' => $this->quizzes->hasPassed($user, $quiz),
        ]);
    }

    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();

        if (! $this->canAccessQuiz($user, $quiz)) {
            return $this->denyAccess($quiz);
        }

        $validated = $request->validate([
            'answers' => 'nullable|array',
            'answers.*' => 'nullable|string',
        ]);

        $attempt = $this->quizzes->submitAttempt($user, $quiz, $validated['answers'] ?? []);

        return redirect()
            ->route('quizzes.results', ['quiz' => $quiz->id, 'attempt' => $attempt->id])
            ->with('success', $attempt->passed ? 'مبروك! اجتزت الاختبار.' : 'لم تجتز الاختبار هذه المرة، يمكنك إعادة المحاولة.');
    }

    public function results(Quiz $quiz, QuizAttempt $attempt): View|RedirectResponse
    {
        $user = auth()->user();

        if ($attempt->quiz_id !== $quiz->id) {
            abort(404);
        }

        $isOwner = (int) $attempt->user_id === (int) $user->id;
        $isStaff = ($user->role ?? null) === 'admin'
            || (int) $quiz->course->instructor_id === (int) $user->id;

        if (! $isOwner && ! $isStaff) {
            abort(403, 'لا يمكنك عرض نتيجة اختبار مستخدم آخر.');
        }

        $quiz->load(['questions', 'course']);

        $questions = $quiz->questions->map(function ($question) use ($attempt) {
            $answers = $attempt->answers ?? [];
            $given = $answers[$question->id] ?? $answers[(string) $question->id] ?? null;
            $question->given_answer = $given;
            $question->is_correct = $given !== null && (string) $given === (string) $question->correct_answer;

            return $question;
        });

        return view('quizzes.results', [
            'quiz' => $quiz,
            'attempt' => $attempt,
            'questions' => $questions,
        ]);
    }

    /**
     * Quiz access: enrolled (active/completed) OR course instructor OR admin.
     * Controller-side guard — worker 2's `enrolled` middleware does not exist yet.
     */
    public function canAccessQuiz(User $user, Quiz $quiz): bool
    {
        $course = $quiz->course;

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

    protected function denyAccess(Quiz $quiz): RedirectResponse
    {
        if (Route::has('courses.show')) {
            return redirect()
                ->route('courses.show', $quiz->course->slug ?? $quiz->course->id)
                ->with('error', 'يجب الاشتراك في الدورة أولاً للوصول إلى هذا الاختبار.');
        }

        return redirect('/')
            ->with('error', 'يجب الاشتراك في الدورة أولاً للوصول إلى هذا الاختبار.');
    }
}
