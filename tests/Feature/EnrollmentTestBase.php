<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Coupon;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared setup for worker-2 (enrollment / coupons / payments) tests.
 * Uses the real Course/Lesson models (worker 1) and User roles (worker 5).
 */
abstract class EnrollmentTestBase extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected User $student2;
    protected User $instructor;
    protected User $admin;
    protected Course $paidCourse;
    protected Course $freeCourse;
    protected CourseSection $section;
    protected Lesson $freeLesson;
    protected Lesson $paidLesson;

    protected function setUp(): void
    {
        parent::setUp();

        $category = CourseCategory::create([
            'name' => 'برمجة',
            'slug' => 'programming',
            'description' => 'دورات البرمجة',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->instructor = User::factory()->create(['role' => 'instructor', 'name' => 'أحمد الشريف']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->student2 = User::factory()->create(['role' => 'student']);

        $this->paidCourse = Course::create([
            'instructor_id' => $this->instructor->id,
            'category_id' => $category->id,
            'title' => 'أساسيات لارافيل',
            'slug' => 'laravel-basics',
            'description' => 'تعلم لارافيل من الصفر',
            'price' => 249.00,
            'level' => 'beginner',
            'is_published' => true,
            'is_featured' => true,
        ]);

        $this->freeCourse = Course::create([
            'instructor_id' => $this->instructor->id,
            'category_id' => $category->id,
            'title' => 'التجارة الإلكترونية من الصفر',
            'slug' => 'ecommerce-free',
            'description' => 'دورة مجانية',
            'price' => 0,
            'level' => 'beginner',
            'is_published' => true,
            'is_featured' => false,
        ]);

        $this->section = CourseSection::create([
            'course_id' => $this->paidCourse->id,
            'title' => 'مقدمة',
            'sort_order' => 1,
        ]);

        $this->freeLesson = Lesson::create([
            'section_id' => $this->section->id,
            'title' => 'ما هو لارافيل؟',
            'type' => 'text',
            'content' => 'مقدمة عن لارافيل',
            'duration_minutes' => 10,
            'sort_order' => 1,
            'is_free_preview' => true,
        ]);

        $this->paidLesson = Lesson::create([
            'section_id' => $this->section->id,
            'title' => 'المسارات والتحكم',
            'type' => 'video',
            'content' => 'https://example.local/lesson.mp4',
            'duration_minutes' => 25,
            'sort_order' => 2,
            'is_free_preview' => false,
        ]);
    }

    protected function makeCoupon(array $attrs = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'LEARN10',
            'type' => 'percent',
            'value' => 10,
            'min_price' => 0,
            'course_id' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'is_active' => true,
        ], $attrs));
    }
}
