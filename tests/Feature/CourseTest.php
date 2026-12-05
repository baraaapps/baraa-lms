<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\LessonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Worker 2's student routes do not exist yet, but layouts/app.blade.php
        // calls route('student.courses') / route('student.certificates') for
        // logged-in users. Stub them until worker 2 lands their routes.
        if (! Route::has('student.courses')) {
            Route::get('/my-courses', fn () => '')->name('student.courses');
        }
        if (! Route::has('student.certificates')) {
            Route::get('/my-certificates', fn () => '')->name('student.certificates');
        }
    }

    private function instructor(string $email = 'inst@test.com', string $name = 'مدرب اختبار'): User
    {
        return User::factory()->create(['email' => $email, 'name' => $name, 'role' => 'instructor']);
    }

    private function admin(): User
    {
        return User::factory()->create(['email' => 'admin@test.com', 'role' => 'admin']);
    }

    private function seedCourses(): void
    {
        $this->seed(CourseSeeder::class);
        $this->seed(LessonSeeder::class);
    }

    public function test_courses_index_returns_200(): void
    {
        $this->seedCourses();

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('أساسيات لارافيل')
            ->assertSee('تصميم واجهات عربية')
            ->assertSee('التجارة الإلكترونية من الصفر')
            ->assertDontSee('أساسيات التسويق الرقمي'); // draft, unpublished
    }

    public function test_published_course_show_returns_200(): void
    {
        $this->seedCourses();

        $this->get(route('courses.show', 'laravel-basics'))
            ->assertOk()
            ->assertSee('أساسيات لارافيل')
            ->assertSee('ما هو لارافيل؟')
            ->assertSee('286.35') // 249 × 1.15 VAT-inclusive
            ->assertSee('شامل الضريبة');
    }

    public function test_free_course_shows_free_label(): void
    {
        $this->seedCourses();

        $this->get(route('courses.show', 'ecommerce-from-zero'))
            ->assertOk()
            ->assertSee('مجاني');
    }

    public function test_unpublished_course_show_returns_404(): void
    {
        $this->seedCourses();

        $this->get(route('courses.show', 'digital-marketing-basics'))->assertNotFound();
    }

    public function test_category_page_filters_courses(): void
    {
        $this->seedCourses();

        $this->get(route('courses.category', 'programming'))
            ->assertOk()
            ->assertSee('أساسيات لارافيل')
            ->assertDontSee('تصميم واجهات عربية');
    }

    public function test_search_finds_course_by_title(): void
    {
        $this->seedCourses();

        $this->get(route('courses.search', ['q' => 'لارافيل']))
            ->assertOk()
            ->assertSee('أساسيات لارافيل')
            ->assertDontSee('تصميم واجهات عربية');
    }

    public function test_search_with_no_match_shows_empty_state(): void
    {
        $this->seedCourses();

        $this->get(route('courses.search', ['q' => 'كلمة-غير-موجودة-أبدا']))
            ->assertOk()
            ->assertSee('لا توجد نتائج');
    }

    public function test_slug_must_be_unique_at_database_level(): void
    {
        $this->seedCourses();

        $course = Course::where('slug', 'laravel-basics')->firstOrFail();

        $this->expectException(\Illuminate\Database\QueryException::class);

        Course::create([
            'instructor_id' => $course->instructor_id,
            'category_id' => $course->category_id,
            'title' => 'نسخة مكررة',
            'slug' => 'laravel-basics',
            'description' => 'وصف',
            'price' => 10,
            'level' => 'beginner',
        ]);
    }

    public function test_instructor_cannot_create_course_with_duplicate_slug(): void
    {
        $this->seedCourses();
        $instructor = $this->instructor();

        $category = CourseCategory::where('slug', 'programming')->firstOrFail();

        $this->actingAs($instructor)->post(route('instructor.courses.store'), [
            'title' => 'دورة مكررة',
            'slug' => 'laravel-basics',
            'category_id' => $category->id,
            'description' => 'وصف',
            'price' => 100,
            'level' => 'beginner',
        ])->assertSessionHasErrors('slug');
    }

    public function test_guest_cannot_access_instructor_course_create(): void
    {
        $this->get(route('instructor.courses.create'))->assertRedirect(route('login'));
    }

    public function test_instructor_can_create_course(): void
    {
        $category = CourseCategory::create(['name' => 'برمجة', 'slug' => 'programming', 'sort_order' => 1]);
        $instructor = $this->instructor();

        $this->actingAs($instructor)->post(route('instructor.courses.store'), [
            'title' => 'دورة جديدة',
            'slug' => 'new-course',
            'category_id' => $category->id,
            'description' => 'وصف الدورة',
            'price' => 99,
            'level' => 'intermediate',
        ])->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'slug' => 'new-course',
            'instructor_id' => $instructor->id,
            'is_published' => false,
        ]);
    }

    public function test_instructor_cannot_edit_another_instructors_course(): void
    {
        $this->seedCourses();

        $owner = User::where('email', 'instructor@baraaapps.com')->firstOrFail();
        $other = $this->instructor('other@test.com', 'مدرب آخر');
        $course = Course::where('slug', 'laravel-basics')->firstOrFail();

        $this->assertSame($owner->id, $course->instructor_id);

        $this->actingAs($other)->get(route('instructor.courses.edit', $course))->assertForbidden();
        $this->actingAs($other)->put(route('instructor.courses.update', $course), [
            'title' => 'عنوان مخترق',
            'slug' => 'laravel-basics',
            'category_id' => $course->category_id,
            'description' => 'وصف',
            'price' => 1,
            'level' => 'beginner',
        ])->assertForbidden();
    }

    public function test_instructor_can_add_section_and_lesson(): void
    {
        $this->seedCourses();

        $instructor = User::where('email', 'instructor@baraaapps.com')->firstOrFail();
        $course = Course::where('slug', 'laravel-basics')->firstOrFail();

        $this->actingAs($instructor)
            ->post(route('instructor.sections.store', $course), [
                'title' => 'قسم جديد',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('course_sections', [
            'course_id' => $course->id,
            'title' => 'قسم جديد',
        ]);

        $section = $course->sections()->where('title', 'قسم جديد')->firstOrFail();

        $this->actingAs($instructor)
            ->post(route('instructor.lessons.store', $section), [
                'title' => 'درس جديد',
                'type' => 'text',
                'content' => 'محتوى الدرس',
                'duration_minutes' => 10,
                'is_free_preview' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('lessons', [
            'section_id' => $section->id,
            'title' => 'درس جديد',
            'type' => 'text',
            'is_free_preview' => true,
        ]);
    }

    public function test_admin_can_toggle_publish(): void
    {
        $this->seedCourses();

        $admin = $this->admin();
        $course = Course::where('slug', 'digital-marketing-basics')->firstOrFail();
        $this->assertFalse($course->is_published);

        $this->actingAs($admin)
            ->post(route('admin.courses.toggle-publish', $course))
            ->assertRedirect();

        $this->assertTrue($course->fresh()->is_published);

        // Now the course is publicly visible.
        $this->get(route('courses.show', 'digital-marketing-basics'))->assertOk();
    }

    public function test_non_admin_cannot_toggle_publish(): void
    {
        $this->seedCourses();

        $instructor = $this->instructor();
        $course = Course::where('slug', 'digital-marketing-basics')->firstOrFail();

        $this->actingAs($instructor)
            ->post(route('admin.courses.toggle-publish', $course))
            ->assertForbidden();
    }

    public function test_gross_price_is_vat_inclusive(): void
    {
        $this->seedCourses();

        $course = Course::where('slug', 'laravel-basics')->firstOrFail();
        $this->assertSame(286.35, $course->grossPrice());

        $free = Course::where('slug', 'ecommerce-from-zero')->firstOrFail();
        $this->assertSame(0.0, $free->grossPrice());
        $this->assertTrue($free->isFree());
    }

    public function test_seeded_data_counts(): void
    {
        $this->seedCourses();

        $this->assertSame(4, CourseCategory::count());
        $this->assertSame(4, Course::count());
        $this->assertSame(9, \App\Models\CourseSection::count());
        $this->assertSame(20, \App\Models\Lesson::count());
    }
}
