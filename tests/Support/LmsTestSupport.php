<?php

namespace Tests\Support;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test support for worker 4's scope.
 *
 * Workers 1 (courses/lessons) and 2 (enrollments) have not delivered their
 * models/tables yet, so this trait creates the missing dependency tables
 * (only when they do not already exist) and loads minimal stub models
 * (only when the real class does not exist). Once the real workers deliver,
 * this trait becomes a no-op and the real models/tables are used.
 */
trait LmsTestSupport
{
    protected function setUpLmsSupport(): void
    {
        $this->loadStubModel(Course::class, 'Course.php');
        $this->loadStubModel(CourseCategory::class, 'CourseCategory.php');
        $this->loadStubModel(CourseSection::class, 'CourseSection.php');
        $this->loadStubModel(Lesson::class, 'Lesson.php');
        $this->loadStubModel(Enrollment::class, 'Enrollment.php');

        $this->createDependencyTables();
    }

    protected function loadStubModel(string $class, string $file): void
    {
        if (! class_exists($class)) {
            require_once __DIR__ . '/Models/' . $file;
        }
    }

    protected function createDependencyTables(): void
    {
        if (! Schema::hasTable('course_categories')) {
            Schema::create('course_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('course_categories')->nullOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description');
                $table->longText('content')->nullable();
                $table->decimal('price', 12, 2)->default(0);
                $table->string('level')->default('beginner');
                $table->string('language')->default('العربية');
                $table->unsignedInteger('duration_hours')->nullable();
                $table->string('image')->nullable();
                $table->boolean('is_published')->default(false);
                $table->boolean('is_featured')->default(false);
                $table->string('meta_title')->nullable();
                $table->string('meta_description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('course_sections')) {
            Schema::create('course_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->string('title');
                $table->unsignedInteger('sort_order')->default(0);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lessons')) {
            Schema::create('lessons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('section_id')->constrained('course_sections')->cascadeOnDelete();
                $table->string('title');
                $table->string('type')->default('text');
                $table->text('content')->nullable();
                $table->unsignedInteger('duration_minutes')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_free_preview')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('enrollments')) {
            Schema::create('enrollments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->string('status')->default('active');
                $table->string('coupon_code')->nullable();
                $table->decimal('net_amount', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('vat_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->timestamp('enrolled_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'course_id']);
            });
        }
    }

    // --- Fixture helpers (forceFill so they work with stub or real models) ---

    protected function makeUser(string $role = 'student', array $overrides = []): User
    {
        $user = User::factory()->create($overrides);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    protected function makeCourse(User $instructor, array $overrides = []): Course
    {
        // courses.category_id is NOT NULL in the real schema.
        $category = CourseCategory::firstOrCreate(
            ['slug' => 'test-category'],
            ['name' => 'فئة اختبار', 'is_active' => true, 'sort_order' => 0]
        );

        $course = new Course;
        $course->forceFill(array_merge([
            'instructor_id' => $instructor->id,
            'category_id' => $category->id,
            'title' => 'دورة اختبار',
            'slug' => 'test-course-' . uniqid(),
            'description' => 'وصف الدورة',
            'price' => 0,
            'level' => 'beginner',
            'is_published' => true,
        ], $overrides))->save();

        return $course;
    }

    protected function makeSection(Course $course, array $overrides = []): CourseSection
    {
        $section = new CourseSection;
        $section->forceFill(array_merge([
            'course_id' => $course->id,
            'title' => 'قسم اختبار',
            'sort_order' => 0,
        ], $overrides))->save();

        return $section;
    }

    protected function makeLesson(CourseSection $section, array $overrides = []): Lesson
    {
        $lesson = new Lesson;
        $lesson->forceFill(array_merge([
            'section_id' => $section->id,
            'title' => 'درس اختبار',
            'type' => 'text',
            'content' => 'محتوى الدرس',
            'duration_minutes' => 10,
            'sort_order' => 0,
        ], $overrides))->save();

        return $lesson;
    }

    /** A course with 2 sections × 2 lessons (4 lessons total). */
    protected function makeCourseWithLessons(User $instructor, array $courseOverrides = []): array
    {
        $course = $this->makeCourse($instructor, $courseOverrides);
        $lessons = [];

        foreach ([0, 1] as $s) {
            $section = $this->makeSection($course, ['title' => 'قسم ' . ($s + 1), 'sort_order' => $s]);
            foreach ([0, 1] as $l) {
                $lessons[] = $this->makeLesson($section, ['title' => 'درس ' . ($s * 2 + $l + 1), 'sort_order' => $l]);
            }
        }

        return [$course, $lessons];
    }

    protected function completeLesson(User $user, Lesson $lesson): LessonCompletion
    {
        return LessonCompletion::firstOrCreate([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ], ['completed_at' => now()]);
    }

    protected function completeAllLessons(User $user, array $lessons): void
    {
        foreach ($lessons as $lesson) {
            $this->completeLesson($user, $lesson);
        }
    }

    protected function makeFinalQuiz(Course $course, array $overrides = []): Quiz
    {
        $quiz = new Quiz;
        $quiz->forceFill(array_merge([
            'course_id' => $course->id,
            'lesson_id' => null,
            'title' => 'الاختبار النهائي',
            'pass_mark' => 70,
            'is_final' => true,
        ], $overrides))->save();

        return $quiz;
    }

    protected function attemptQuiz(User $user, Quiz $quiz, bool $passed = true, float $score = 90): QuizAttempt
    {
        return QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'answers' => [],
            'score' => $score,
            'passed' => $passed,
        ]);
    }

    protected function enroll(User $user, Course $course, array $overrides = []): Enrollment
    {
        $enrollment = new Enrollment;
        $enrollment->forceFill(array_merge([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'active',
            'net_amount' => 0,
            'discount' => 0,
            'vat_amount' => 0,
            'total_amount' => 0,
            'enrolled_at' => now(),
        ], $overrides))->save();

        return $enrollment;
    }
}
