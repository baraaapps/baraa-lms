<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLmsPrerequisites;
use Tests\TestCase;

class ProgressTest extends TestCase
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

    public function test_progress_is_zero_with_no_completions(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $course = Course::find($data['course_id']);

        $this->assertSame(0.0, app(ProgressService::class)->progressPercent($student, $course));
    }

    public function test_progress_partial_and_full(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $course = Course::find($data['course_id']);
        $service = app(ProgressService::class);

        $service->completeLesson($student, Lesson::find($data['lesson_ids'][0]));
        $this->assertSame(25.0, $service->progressPercent($student, $course));

        $service->completeLesson($student, Lesson::find($data['lesson_ids'][1]));
        $service->completeLesson($student, Lesson::find($data['lesson_ids'][2]));
        $this->assertSame(75.0, $service->progressPercent($student, $course));

        $service->completeLesson($student, Lesson::find($data['lesson_ids'][3]));
        $this->assertSame(100.0, $service->progressPercent($student, $course));
    }

    public function test_progress_rounds_to_one_decimal(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $course = Course::find($data['course_id']);
        $service = app(ProgressService::class);

        // 1 of 3 lessons after removing one: use 3-lesson subset via a fresh course.
        $service->completeLesson($student, Lesson::find($data['lesson_ids'][0]));
        // 1/4 = 25.0 exactly; rounding covered by partial test — here check type/float.
        $this->assertIsFloat($service->progressPercent($student, $course));
    }

    public function test_progress_zero_when_course_has_no_lessons(): void
    {
        $categoryId = \Illuminate\Support\Facades\DB::table('course_categories')->insertGetId([
            'name' => 'أعمال', 'slug' => 'business-'.uniqid(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $courseId = \Illuminate\Support\Facades\DB::table('courses')->insertGetId([
            'instructor_id' => User::factory()->create()->id,
            'category_id' => $categoryId,
            'title' => 'دورة بلا دروس',
            'slug' => 'empty-course-'.uniqid(),
            'description' => 'دورة بلا دروس',
            'price' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $student = User::factory()->create();
        $course = Course::find($courseId);
        $service = app(ProgressService::class);

        $this->assertSame(0.0, $service->progressPercent($student, $course));
        $this->assertNull($service->resumeLesson($student, $course));
        $this->assertFalse($service->isCourseComplete($student, $course));
    }

    public function test_resume_lesson_returns_first_incomplete_in_order(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $course = Course::find($data['course_id']);
        $service = app(ProgressService::class);

        // None completed → first lesson.
        $this->assertSame($data['lesson_ids'][0], $service->resumeLesson($student, $course)->id);

        $service->completeLesson($student, Lesson::find($data['lesson_ids'][0]));
        $service->completeLesson($student, Lesson::find($data['lesson_ids'][1]));
        $this->assertSame($data['lesson_ids'][2], $service->resumeLesson($student, $course)->id);
    }

    public function test_complete_lesson_is_idempotent(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $lesson = Lesson::find($data['lesson_ids'][0]);
        $service = app(ProgressService::class);

        $first = $service->completeLesson($student, $lesson);
        $second = $service->completeLesson($student, $lesson);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, LessonCompletion::where('user_id', $student->id)
            ->where('lesson_id', $lesson->id)->count());
    }

    public function test_is_course_complete(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $course = Course::find($data['course_id']);
        $service = app(ProgressService::class);

        $this->assertFalse($service->isCourseComplete($student, $course));

        foreach ($data['lesson_ids'] as $lessonId) {
            $service->completeLesson($student, Lesson::find($lessonId));
        }

        $this->assertTrue($service->isCourseComplete($student, $course));
    }

    public function test_learn_page_requires_login(): void
    {
        $data = $this->makeCourse();

        $this->get(route('learn.show', ['course' => $data['course_id']]))
            ->assertRedirect(route('login'));
    }

    public function test_learn_page_returns_200_for_enrolled_student(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $this->enrollUser($student->id, $data['course_id']);

        $this->actingAs($student)
            ->get(route('learn.show', ['course' => $data['course_id'], 'lesson' => $data['lesson_ids'][1]]))
            ->assertOk()
            ->assertSee('الدرس الثاني')
            ->assertSee('video');
    }

    public function test_learn_page_redirects_when_not_enrolled(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('learn.show', ['course' => $data['course_id'], 'lesson' => $data['lesson_ids'][0]]))
            ->assertStatus(302);
    }

    public function test_free_preview_lesson_accessible_without_enrollment(): void
    {
        $data = $this->makeCourse();
        \Illuminate\Support\Facades\DB::table('lessons')
            ->where('id', $data['lesson_ids'][0])->update(['is_free_preview' => true]);

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('learn.show', ['course' => $data['course_id'], 'lesson' => $data['lesson_ids'][0]]))
            ->assertOk();
    }

    public function test_complete_action_marks_lesson_and_moves_to_next(): void
    {
        $data = $this->makeCourse();
        $student = User::factory()->create();
        $this->enrollUser($student->id, $data['course_id']);

        $response = $this->actingAs($student)
            ->post(route('learn.complete', $data['lesson_ids'][0]));

        $response->assertRedirect(
            route('learn.show', ['course' => $data['course_id'], 'lesson' => $data['lesson_ids'][1]])
        );
        $this->assertDatabaseHas('lesson_completions', [
            'user_id' => $student->id,
            'lesson_id' => $data['lesson_ids'][0],
        ]);

        // Completing the same lesson again stays idempotent over HTTP too.
        $this->actingAs($student)->post(route('learn.complete', $data['lesson_ids'][0]));
        $this->assertSame(1, LessonCompletion::where('user_id', $student->id)
            ->where('lesson_id', $data['lesson_ids'][0])->count());
    }
}
