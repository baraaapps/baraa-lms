<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsTestSupport;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase, LmsTestSupport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLmsSupport();
    }

    protected function service(): CertificateService
    {
        return app(CertificateService::class);
    }

    /** @test */
    public function test_not_eligible_when_lessons_incomplete(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);
        $this->makeFinalQuiz($course);

        // Only 2 of 4 lessons complete.
        $this->completeLesson($student, $lessons[0]);
        $this->completeLesson($student, $lessons[1]);

        $this->assertFalse($this->service()->eligible($student, $course));
        $this->assertNull($this->service()->issue($student, $course));
    }

    /** @test */
    public function test_not_eligible_when_final_quiz_failed(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);
        $quiz = $this->makeFinalQuiz($course);

        $this->completeAllLessons($student, $lessons);
        $this->attemptQuiz($student, $quiz, passed: false, score: 40);

        $this->assertFalse($this->service()->eligible($student, $course));
        $this->assertNull($this->service()->issue($student, $course));
    }

    /** @test */
    public function test_eligible_when_lessons_complete_and_final_quiz_passed(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);
        $quiz = $this->makeFinalQuiz($course);

        $this->completeAllLessons($student, $lessons);
        $this->attemptQuiz($student, $quiz, passed: true, score: 90);

        $this->assertTrue($this->service()->eligible($student, $course));

        $certificate = $this->service()->issue($student, $course);

        $this->assertNotNull($certificate);
        $this->assertMatchesRegularExpression('/^BARAA-CERT-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $certificate->code);
        $this->assertEquals($student->id, $certificate->user_id);
        $this->assertEquals($course->id, $certificate->course_id);
    }

    /** @test */
    public function test_eligible_with_lessons_only_when_course_has_no_final_quiz(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->completeAllLessons($student, $lessons);

        $this->assertTrue($this->service()->eligible($student, $course));
        $this->assertNotNull($this->service()->issue($student, $course));
    }

    /** @test */
    public function test_issue_is_idempotent_and_returns_existing_certificate(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);
        $quiz = $this->makeFinalQuiz($course);

        $this->completeAllLessons($student, $lessons);
        $this->attemptQuiz($student, $quiz, passed: true, score: 85);

        $first = $this->service()->issue($student, $course);
        $second = $this->service()->issue($student, $course);

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals($first->code, $second->code);
        $this->assertEquals(1, Certificate::where('user_id', $student->id)->where('course_id', $course->id)->count());
    }

    /** @test */
    public function test_verify_returns_certificate_for_valid_code_and_null_for_invalid(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->completeAllLessons($student, $lessons);
        $certificate = $this->service()->issue($student, $course);

        $found = $this->service()->verify($certificate->code);
        $this->assertNotNull($found);
        $this->assertEquals($certificate->id, $found->id);

        $this->assertNull($this->service()->verify('BARAA-CERT-XXXX-XXXX'));
        $this->assertNull($this->service()->verify('not-a-code'));
    }

    /** @test */
    public function test_certificate_show_page_is_visible_to_owner_and_forbidden_to_others(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $other = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->completeAllLessons($student, $lessons);
        $certificate = $this->service()->issue($student, $course);

        // Guest is redirected to login.
        $this->get(route('certificates.show', $certificate))->assertRedirect(route('login'));

        // Another student gets 403.
        $this->actingAs($other)->get(route('certificates.show', $certificate))->assertForbidden();

        // Owner sees the certificate page with name, course and code.
        $this->actingAs($student)->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee($course->title)
            ->assertSee($certificate->code);

        // The course instructor may view it too.
        $this->actingAs($instructor)->get(route('certificates.show', $certificate))->assertOk();

        // An admin may view it too.
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get(route('certificates.show', $certificate))->assertOk();
    }

    /** @test */
    public function test_public_verify_page_shows_result_for_valid_and_invalid_codes(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        [$course, $lessons] = $this->makeCourseWithLessons($instructor);

        $this->completeAllLessons($student, $lessons);
        $certificate = $this->service()->issue($student, $course);

        $this->get(route('certificates.verify', $certificate->code))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee($course->title)
            ->assertSee('صحيحة');

        $this->get(route('certificates.verify', 'BARAA-CERT-XXXX-XXXX'))
            ->assertOk()
            ->assertSee('لم يتم العثور');
    }
}
