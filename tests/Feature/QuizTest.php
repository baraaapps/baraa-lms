<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\QuizService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLmsPrerequisites;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase, CreatesLmsPrerequisites;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLmsPrerequisites();
    }

    protected function tearDown(): void
    {
        $this->tearDownLmsPrerequisites();
        parent::tearDown();
    }

    protected function makeQuiz(int $courseId, int $passMark = 70): Quiz
    {
        $quiz = Quiz::create([
            'course_id' => $courseId,
            'title' => 'اختبار تجريبي',
            'description' => 'اختبار للتحقق',
            'pass_mark' => $passMark,
            'is_final' => true,
        ]);

        QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq', 'question' => 'س1',
            'options' => ['أ', 'ب', 'ج'], 'correct_answer' => 'أ', 'sort_order' => 1,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq', 'question' => 'س2',
            'options' => ['أ', 'ب', 'ج'], 'correct_answer' => 'ب', 'sort_order' => 2,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'true_false', 'question' => 'س3',
            'options' => null, 'correct_answer' => 'صح', 'sort_order' => 3,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'true_false', 'question' => 'س4',
            'options' => null, 'correct_answer' => 'خطأ', 'sort_order' => 4,
        ]);

        return $quiz->fresh();
    }

    protected function correctAnswers(Quiz $quiz): array
    {
        $answers = [];
        foreach ($quiz->questions as $question) {
            $answers[$question->id] = $question->correct_answer;
        }

        return $answers;
    }

    public function test_grade_all_correct_passes_with_100(): void
    {
        $data = $this->makeCourse();
        $quiz = $this->makeQuiz($data['course_id']);

        $result = app(QuizService::class)->grade($quiz, $this->correctAnswers($quiz));

        $this->assertSame(100.0, $result['score']);
        $this->assertTrue($result['passed']);
        $this->assertSame(4, $result['correct']);
        $this->assertSame(4, $result['total']);
    }

    public function test_grade_partial_below_pass_mark_fails(): void
    {
        $data = $this->makeCourse();
        $quiz = $this->makeQuiz($data['course_id']);
        $answers = $this->correctAnswers($quiz);

        // 2 of 4 correct = 50% < 70 pass mark.
        $questions = $quiz->questions->values();
        $answers[$questions[2]->id] = 'خطأ';
        $answers[$questions[3]->id] = 'صح';

        $result = app(QuizService::class)->grade($quiz, $answers);

        $this->assertSame(50.0, $result['score']);
        $this->assertFalse($result['passed']);
        $this->assertSame(2, $result['correct']);
    }

    public function test_grade_partial_at_or_above_pass_mark_passes(): void
    {
        $data = $this->makeCourse();
        $quiz = $this->makeQuiz($data['course_id']);
        $answers = $this->correctAnswers($quiz);

        // 3 of 4 correct = 75% >= 70.
        $questions = $quiz->questions->values();
        $answers[$questions[3]->id] = 'صح';

        $result = app(QuizService::class)->grade($quiz, $answers);

        $this->assertSame(75.0, $result['score']);
        $this->assertTrue($result['passed']);
    }

    public function test_submit_attempt_stores_answers_and_score(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $quiz = $this->makeQuiz($data['course_id']);
        $answers = $this->correctAnswers($quiz);

        $attempt = app(QuizService::class)->submitAttempt($student, $quiz, $answers);

        $this->assertInstanceOf(QuizAttempt::class, $attempt);
        $this->assertSame(100.0, (float) $attempt->score);
        $this->assertTrue($attempt->passed);
        $this->assertSame($answers, $attempt->answers);
        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $student->id, 'quiz_id' => $quiz->id, 'passed' => true,
        ]);
    }

    public function test_retakes_create_separate_attempts(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $quiz = $this->makeQuiz($data['course_id']);
        $service = app(QuizService::class);

        $service->submitAttempt($student, $quiz, $this->correctAnswers($quiz));
        $service->submitAttempt($student, $quiz, []);

        $this->assertSame(2, QuizAttempt::where('user_id', $student->id)
            ->where('quiz_id', $quiz->id)->count());
    }

    public function test_has_passed(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $quiz = $this->makeQuiz($data['course_id']);
        $service = app(QuizService::class);

        $this->assertFalse($service->hasPassed($student, $quiz));

        $service->submitAttempt($student, $quiz, []); // failing attempt
        $this->assertFalse($service->hasPassed($student, $quiz));

        $service->submitAttempt($student, $quiz, $this->correctAnswers($quiz));
        $this->assertTrue($service->hasPassed($student, $quiz));
    }

    public function test_quiz_page_requires_login(): void
    {
        $data = $this->makeCourse();
        $quiz = $this->makeQuiz($data['course_id']);

        $this->get(route('quizzes.show', $quiz->id))
            ->assertRedirect(route('login'));
    }

    public function test_quiz_requires_enrollment(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $quiz = $this->makeQuiz($data['course_id']);

        $this->actingAs($student)
            ->get(route('quizzes.show', $quiz->id))
            ->assertStatus(302);
    }

    public function test_quiz_page_returns_200_for_enrolled_student(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $this->enrollUser($student->id, $data['course_id']);
        $quiz = $this->makeQuiz($data['course_id']);

        $this->actingAs($student)
            ->get(route('quizzes.show', $quiz->id))
            ->assertOk()
            ->assertSee('اختبار تجريبي')
            ->assertSee('س1');
    }

    public function test_quiz_submit_and_results_flow(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $this->enrollUser($student->id, $data['course_id']);
        $quiz = $this->makeQuiz($data['course_id']);

        $response = $this->actingAs($student)->post(route('quizzes.submit', $quiz->id), [
            'answers' => $this->correctAnswers($quiz),
        ]);

        $attempt = QuizAttempt::where('user_id', $student->id)->first();
        $this->assertNotNull($attempt);
        $response->assertRedirect(route('quizzes.results', ['quiz' => $quiz->id, 'attempt' => $attempt->id]));

        $this->actingAs($student)
            ->get(route('quizzes.results', ['quiz' => $quiz->id, 'attempt' => $attempt->id]))
            ->assertOk()
            ->assertSee('100')
            ->assertSee('اجتزت الاختبار');
    }

    public function test_results_page_forbidden_for_other_student(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $other = User::factory()->create();
        $this->enrollUser($student->id, $data['course_id']);
        $this->enrollUser($other->id, $data['course_id']);
        $quiz = $this->makeQuiz($data['course_id']);

        $attempt = app(QuizService::class)->submitAttempt($student, $quiz, $this->correctAnswers($quiz));

        $this->actingAs($other)
            ->get(route('quizzes.results', ['quiz' => $quiz->id, 'attempt' => $attempt->id]))
            ->assertForbidden();
    }
}
