<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsTestSupport;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase, LmsTestSupport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLmsSupport();
    }

    /** @test */
    public function test_guest_cannot_store_a_review(): void
    {
        $instructor = $this->makeUser('instructor');
        $course = $this->makeCourse($instructor);

        $this->post(route('reviews.store', $course), ['rating' => 5])
            ->assertRedirect(route('login'));

        $this->assertEquals(0, Review::count());
    }

    /** @test */
    public function test_non_enrolled_student_cannot_review(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($instructor);

        $this->actingAs($student)
            ->post(route('reviews.store', $course), ['rating' => 5, 'body' => 'رائعة'])
            ->assertForbidden();

        $this->assertEquals(0, Review::count());
    }

    /** @test */
    public function test_enrolled_student_can_store_a_review(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $this->actingAs($student)
            ->post(route('reviews.store', $course), ['rating' => 5, 'body' => 'دورة ممتازة'])
            ->assertRedirect();

        $review = Review::where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertNotNull($review);
        $this->assertEquals(5, $review->rating);
        $this->assertEquals('دورة ممتازة', $review->body);
    }

    /** @test */
    public function test_rating_must_be_between_1_and_5(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        foreach ([0, 6] as $badRating) {
            $this->actingAs($student)
                ->post(route('reviews.store', $course), ['rating' => $badRating])
                ->assertSessionHasErrors('rating');
        }

        // Missing rating is also invalid.
        $this->actingAs($student)
            ->post(route('reviews.store', $course), ['body' => 'بدون تقييم'])
            ->assertSessionHasErrors('rating');

        $this->assertEquals(0, Review::count());
    }

    /** @test */
    public function test_second_review_updates_the_existing_one(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $this->actingAs($student)->post(route('reviews.store', $course), ['rating' => 4, 'body' => 'جيدة']);
        $this->actingAs($student)->post(route('reviews.store', $course), ['rating' => 5, 'body' => 'غيّرت رأيي، ممتازة']);

        $this->assertEquals(1, Review::where('user_id', $student->id)->where('course_id', $course->id)->count());

        $review = Review::where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertEquals(5, $review->rating);
        $this->assertEquals('غيّرت رأيي، ممتازة', $review->body);
    }

    /** @test */
    public function test_review_form_partial_renders(): void
    {
        $instructor = $this->makeUser('instructor');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $this->actingAs($student);
        $html = view('reviews._form', ['course' => $course, 'userReview' => null])->render();

        $this->assertStringContainsString(route('reviews.store', $course), $html);
        $this->assertStringContainsString('name="rating"', $html);
        $this->assertStringContainsString('name="body"', $html);
    }
}
