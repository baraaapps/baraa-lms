<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;

class QuizService
{
    /**
     * Grade answers (keyed by question id) against the quiz questions.
     * ['score'=>float, 'passed'=>bool, 'correct'=>int, 'total'=>int]
     */
    public function grade(Quiz $quiz, array $answers): array
    {
        $questions = $quiz->questions()->orderBy('sort_order')->get();
        $total = $questions->count();
        $correct = 0;

        foreach ($questions as $question) {
            $given = $answers[$question->id] ?? $answers[(string) $question->id] ?? null;

            if ($given !== null && (string) $given === (string) $question->correct_answer) {
                $correct++;
            }
        }

        $score = $total > 0 ? round($correct / $total * 100, 1) : 0.0;

        return [
            'score' => $score,
            'passed' => $score >= (int) $quiz->pass_mark,
            'correct' => $correct,
            'total' => $total,
        ];
    }

    /**
     * Store an attempt. Retakes are allowed — each attempt is a new row.
     */
    public function submitAttempt(User $user, Quiz $quiz, array $answers): QuizAttempt
    {
        $result = $this->grade($quiz, $answers);

        return QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'answers' => $answers,
            'score' => $result['score'],
            'passed' => $result['passed'],
        ]);
    }

    public function hasPassed(User $user, Quiz $quiz): bool
    {
        return QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->where('passed', true)
            ->exists();
    }
}
