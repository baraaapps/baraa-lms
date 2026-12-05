<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsTestSupport;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use RefreshDatabase, LmsTestSupport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLmsSupport();
    }

    /** @test */
    public function test_student_can_ask_a_question_on_a_lesson(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->actingAs($student)
            ->post(route('qa.ask', $lessons[0]), ['body' => 'ما الفرق بين المسارات والتحكم؟'])
            ->assertRedirect();

        $question = Question::where('lesson_id', $lessons[0]->id)->first();
        $this->assertNotNull($question);
        $this->assertEquals($student->id, $question->user_id);
        $this->assertEquals('ما الفرق بين المسارات والتحكم؟', $question->body);
    }

    /** @test */
    public function test_guest_cannot_ask_or_answer(): void
    {
        $instructor = $this->makeUser('instructor');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->post(route('qa.ask', $lessons[0]), ['body' => 'سؤال؟'])->assertRedirect(route('login'));

        $student = $this->makeUser('student');
        $question = Question::create([
            'lesson_id' => $lessons[0]->id,
            'user_id' => $student->id,
            'body' => 'سؤال موجود',
        ]);

        $this->post(route('qa.answer', $question), ['body' => 'إجابة؟'])->assertRedirect(route('login'));

        $this->assertEquals(0, Answer::count());
    }

    /** @test */
    public function test_question_body_is_required(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->actingAs($student)
            ->post(route('qa.ask', $lessons[0]), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertEquals(0, Question::count());
    }

    /** @test */
    public function test_instructor_answer_is_flagged_as_instructor(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $question = Question::create([
            'lesson_id' => $lessons[0]->id,
            'user_id' => $student->id,
            'body' => 'سؤال للمدرب',
        ]);

        $this->actingAs($instructor)
            ->post(route('qa.answer', $question), ['body' => 'إجابة المدرب'])
            ->assertRedirect();

        $answer = Answer::where('question_id', $question->id)->first();
        $this->assertNotNull($answer);
        $this->assertTrue($answer->is_instructor);
        $this->assertEquals('إجابة المدرب', $answer->body);
    }

    /** @test */
    public function test_student_answer_is_not_flagged_as_instructor(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $otherStudent = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $question = Question::create([
            'lesson_id' => $lessons[0]->id,
            'user_id' => $student->id,
            'body' => 'سؤال للزملاء',
        ]);

        $this->actingAs($otherStudent)
            ->post(route('qa.answer', $question), ['body' => 'إجابة زميل'])
            ->assertRedirect();

        $answer = Answer::where('question_id', $question->id)->first();
        $this->assertNotNull($answer);
        $this->assertFalse($answer->is_instructor);
    }

    /** @test */
    public function test_qa_partial_renders_questions_answers_and_forms(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);
        $lesson = $lessons[0];

        $question = Question::create([
            'lesson_id' => $lesson->id,
            'user_id' => $student->id,
            'body' => 'سؤال في الصفحة',
        ]);
        Answer::create([
            'question_id' => $question->id,
            'user_id' => $instructor->id,
            'body' => 'إجابة المدرب في الصفحة',
            'is_instructor' => true,
        ]);

        $lesson->load(['questions.user', 'questions.answers.user']);

        $this->actingAs($student);
        $html = view('learn.qa', ['lesson' => $lesson])->render();

        $this->assertStringContainsString('سؤال في الصفحة', $html);
        $this->assertStringContainsString('إجابة المدرب في الصفحة', $html);
        $this->assertStringContainsString('المدرب', $html);
        $this->assertStringContainsString(route('qa.ask', $lesson), $html);
        $this->assertStringContainsString(route('qa.answer', $question), $html);
    }
}
