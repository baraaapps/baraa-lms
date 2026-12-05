<?php

namespace Tests\Feature\Concerns;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * Standalone support for worker-3 tests: workers 1, 2 and 5 own the
 * courses/lessons/enrollments tables, the users.role column and the app
 * layout. Until those land, this trait creates the minimal spec-shaped
 * prerequisites (only if missing) so ProgressTest/QuizTest pass on their own.
 * It never overwrites anything that already exists.
 */
trait CreatesLmsPrerequisites
{
    protected bool $createdTestLayout = false;

    protected function setUpLmsPrerequisites(): void
    {
        $this->createTableIfMissing('course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $this->createTableIfMissing('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users');
            $table->foreignId('category_id')->constrained('course_categories');
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('level')->default('beginner');
            $table->string('language')->default('العربية');
            $table->unsignedInteger('duration_hours')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
        });

        $this->createTableIfMissing('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        $this->createTableIfMissing('lessons', function (Blueprint $table) {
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

        $this->createTableIfMissing('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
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

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('student');
            });
        }

        // Minimal app layout (worker 5 owns layouts/app.blade.php) so the
        // lesson/quiz pages can render standalone. Removed in tearDown.
        $layout = resource_path('views/layouts/app.blade.php');
        if (! file_exists($layout)) {
            if (! is_dir(dirname($layout))) {
                mkdir(dirname($layout), 0777, true);
            }
            file_put_contents($layout, '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>براعة</title></head><body>@yield(\'content\')</body></html>');
            $this->createdTestLayout = true;
        }

        // Register this worker's routes + a stub login route (worker 5 owns
        // auth routes) so HTTP assertions work standalone.
        if (! Route::has('learn.show')) {
            require_once base_path('routes/learn.php');
        }
        if (! Route::has('login')) {
            Route::get('/login', fn () => 'login')->name('login');
        }
    }

    protected function tearDownLmsPrerequisites(): void
    {
        if ($this->createdTestLayout) {
            @unlink(resource_path('views/layouts/app.blade.php'));
            $this->createdTestLayout = false;
        }
    }

    protected function createTableIfMissing(string $name, callable $callback): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $callback);
        }
    }

    /** Build a small course (2 sections, 4 lessons) via plain inserts. */
    protected function makeCourse(array $overrides = []): array
    {
        $categoryId = \Illuminate\Support\Facades\DB::table('course_categories')->insertGetId([
            'name' => 'برمجة',
            'slug' => 'programming-'.uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $instructor = \App\Models\User::factory()->create();
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $instructor->id)->update(['role' => 'instructor']);
        $instructorId = $instructor->id;

        $courseId = \Illuminate\Support\Facades\DB::table('courses')->insertGetId(array_merge([
            'instructor_id' => $instructorId,
            'category_id' => $categoryId,
            'title' => 'دورة اختبار',
            'slug' => 'test-course-'.uniqid(),
            'description' => 'وصف',
            'price' => 100,
            'level' => 'beginner',
            'language' => 'العربية',
            'is_published' => true,
            'is_featured' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        $section1 = \Illuminate\Support\Facades\DB::table('course_sections')->insertGetId([
            'course_id' => $courseId, 'title' => 'القسم الأول', 'sort_order' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $section2 = \Illuminate\Support\Facades\DB::table('course_sections')->insertGetId([
            'course_id' => $courseId, 'title' => 'القسم الثاني', 'sort_order' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $lessonIds = [];
        foreach ([
            [$section1, 'الدرس الأول', 'text', 1, false],
            [$section1, 'الدرس الثاني', 'video', 2, false],
            [$section2, 'الدرس الثالث', 'text', 1, false],
            [$section2, 'الدرس الرابع', 'text', 2, false],
        ] as [$sectionId, $title, $type, $order, $free]) {
            $lessonIds[] = \Illuminate\Support\Facades\DB::table('lessons')->insertGetId([
                'section_id' => $sectionId,
                'title' => $title,
                'type' => $type,
                'content' => $type === 'video' ? 'https://example.com/video.mp4' : 'محتوى الدرس',
                'duration_minutes' => 10,
                'sort_order' => $order,
                'is_free_preview' => $free,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'course_id' => $courseId,
            'instructor_id' => $instructorId,
            'section_ids' => [$section1, $section2],
            'lesson_ids' => $lessonIds,
        ];
    }

    protected function enrollUser(int $userId, int $courseId, string $status = 'active'): void
    {
        \Illuminate\Support\Facades\DB::table('enrollments')->insert([
            'user_id' => $userId,
            'course_id' => $courseId,
            'status' => $status,
            'net_amount' => 100,
            'discount' => 0,
            'vat_amount' => 15,
            'total_amount' => 115,
            'enrolled_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
