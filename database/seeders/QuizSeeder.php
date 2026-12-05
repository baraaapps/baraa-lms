<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\QuizService;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCourse1();
        $this->seedCourse2();
        $this->seedCourse3();
        $this->seedPassingAttemptForCourse3();
    }

    protected function seedCourse1(): void
    {
        $course = Course::where('title', 'أساسيات لارافيل')->first();

        if (! $course) {
            $this->command?->warn('QuizSeeder: course «أساسيات لارافيل» not found, skipping its quizzes.');

            return;
        }

        // «اختبار الأساسيات» — after section 2 («الأساسيات»): attach to its last lesson.
        $section2 = $course->sections()->where('title', 'الأساسيات')->first();
        $attachLessonId = $section2
            ? $section2->lessons()->orderByDesc('sort_order')->first()?->id
            : null;

        $basics = Quiz::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'اختبار الأساسيات'],
            ['lesson_id' => $attachLessonId, 'description' => 'اختبار قصير على أساسيات لارافيل بعد القسم الثاني.', 'pass_mark' => 70, 'is_final' => false]
        );

        $this->seedQuestions($basics, [
            [
                'type' => 'mcq',
                'question' => 'ما هو الأمر المستخدم لإنشاء تحكم (Controller) جديد في لارافيل؟',
                'options' => ['php artisan make:controller', 'php artisan make:model', 'php artisan make:migration', 'php artisan route:list'],
                'correct_answer' => 'php artisan make:controller',
            ],
            [
                'type' => 'mcq',
                'question' => 'أي ملف يحتوي على تعريف مسارات الويب في لارافيل؟',
                'options' => ['routes/web.php', 'config/app.php', 'app/Http/Kernel.php', 'public/index.php'],
                'correct_answer' => 'routes/web.php',
            ],
            [
                'type' => 'true_false',
                'question' => 'قوالب Blade تسمح باستخدام صيغة {{ }} لعرض البيانات.',
                'options' => null,
                'correct_answer' => 'صح',
            ],
        ]);

        $final = Quiz::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'الاختبار النهائي'],
            ['lesson_id' => null, 'description' => 'الاختبار النهائي لدورة أساسيات لارافيل.', 'pass_mark' => 70, 'is_final' => true]
        );

        $this->seedQuestions($final, [
            [
                'type' => 'mcq',
                'question' => 'ما هي قاعدة البيانات الافتراضية التي يستخدمها لارافيل في بيئة التطوير؟',
                'options' => ['SQLite', 'MySQL', 'PostgreSQL', 'MongoDB'],
                'correct_answer' => 'SQLite',
            ],
            [
                'type' => 'mcq',
                'question' => 'أي مما يلي يُستخدم لتعريف علاقة «ينتمي إلى» في نموذج Eloquent؟',
                'options' => ['belongsTo', 'hasMany', 'hasOne', 'morphTo'],
                'correct_answer' => 'belongsTo',
            ],
            [
                'type' => 'true_false',
                'question' => 'الهجرات (Migrations) في لارافيل تُستخدم لإدارة هيكل قاعدة البيانات عبر الكود.',
                'options' => null,
                'correct_answer' => 'صح',
            ],
            [
                'type' => 'mcq',
                'question' => 'ما هو الأمر الصحيح لتشغيل خادم التطوير في لارافيل؟',
                'options' => ['php artisan serve', 'php artisan start', 'php artisan run', 'php artisan server'],
                'correct_answer' => 'php artisan serve',
            ],
        ]);
    }

    protected function seedCourse2(): void
    {
        $course = Course::where('title', 'تصميم واجهات عربية')->first();

        if (! $course) {
            $this->command?->warn('QuizSeeder: course «تصميم واجهات عربية» not found, skipping its quiz.');

            return;
        }

        $final = Quiz::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'الاختبار النهائي'],
            ['lesson_id' => null, 'description' => 'الاختبار النهائي لدورة تصميم واجهات عربية.', 'pass_mark' => 70, 'is_final' => true]
        );

        $this->seedQuestions($final, [
            [
                'type' => 'mcq',
                'question' => 'ما هو الاتجاه الصحيح لكتابة واجهة عربية؟',
                'options' => ['من اليمين إلى اليسار (RTL)', 'من اليسار إلى اليمين (LTR)', 'من الأعلى إلى الأسفل فقط', 'لا فرق بين الاتجاهين'],
                'correct_answer' => 'من اليمين إلى اليسار (RTL)',
            ],
            [
                'type' => 'true_false',
                'question' => 'خاصية direction: rtl في CSS تغيّر اتجاه النص والعناصر إلى اليمين.',
                'options' => null,
                'correct_answer' => 'صح',
            ],
            [
                'type' => 'mcq',
                'question' => 'أي خط عربي يُنصح به عادةً لواجهات الويب العربية؟',
                'options' => ['Cairo', 'Times New Roman', 'Comic Sans', 'Courier New'],
                'correct_answer' => 'Cairo',
            ],
        ]);
    }

    protected function seedCourse3(): void
    {
        $course = Course::where('title', 'التجارة الإلكترونية من الصفر')->first();

        if (! $course) {
            $this->command?->warn('QuizSeeder: course «التجارة الإلكترونية من الصفر» not found, skipping its quiz.');

            return;
        }

        $final = Quiz::firstOrCreate(
            ['course_id' => $course->id, 'title' => 'الاختبار النهائي'],
            ['lesson_id' => null, 'description' => 'الاختبار النهائي لدورة التجارة الإلكترونية من الصفر.', 'pass_mark' => 70, 'is_final' => true]
        );

        $this->seedQuestions($final, [
            [
                'type' => 'mcq',
                'question' => 'ما هي أول خطوة لإنشاء متجر إلكتروني ناجح؟',
                'options' => ['تحديد المنتج والجمهور المستهدف', 'شراء إعلانات مدفوعة', 'تصميم شعار فاخر', 'توظيف فريق كبير'],
                'correct_answer' => 'تحديد المنتج والجمهور المستهدف',
            ],
            [
                'type' => 'true_false',
                'question' => 'الدفع عند الاستلام خيار شائع ومفضل لدى كثير من العملاء في السعودية.',
                'options' => null,
                'correct_answer' => 'صح',
            ],
            [
                'type' => 'mcq',
                'question' => 'ما هي نسبة ضريبة القيمة المضافة في السعودية؟',
                'options' => ['15%', '5%', '10%', '20%'],
                'correct_answer' => '15%',
            ],
        ]);
    }

    /**
     * student@ passes course 3's final quiz, so the seeded certificate (worker 4)
     * for course 3 is valid.
     */
    protected function seedPassingAttemptForCourse3(): void
    {
        $student = User::where('email', 'student@baraaapps.com')->first();
        $course = Course::where('title', 'التجارة الإلكترونية من الصفر')->first();

        if (! $student || ! $course) {
            $this->command?->warn('QuizSeeder: student@ or course 3 not found, skipping seeded passing attempt.');

            return;
        }

        $final = Quiz::where('course_id', $course->id)->where('is_final', true)->first();

        if (! $final) {
            $this->command?->warn('QuizSeeder: course 3 final quiz not found, skipping seeded passing attempt.');

            return;
        }

        $service = app(QuizService::class);

        if ($service->hasPassed($student, $final)) {
            return;
        }

        $answers = [];
        foreach ($final->questions as $question) {
            $answers[$question->id] = $question->correct_answer;
        }

        $service->submitAttempt($student, $final, $answers);
    }

    protected function seedQuestions(Quiz $quiz, array $questions): void
    {
        foreach ($questions as $index => $data) {
            QuizQuestion::firstOrCreate(
                ['quiz_id' => $quiz->id, 'question' => $data['question']],
                [
                    'type' => $data['type'],
                    'options' => $data['options'],
                    'correct_answer' => $data['correct_answer'],
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
