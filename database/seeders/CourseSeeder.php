<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CourseSeeder extends Seeder
{
    /**
     * Seeds categories, courses and their sections.
     * Lessons are seeded by LessonSeeder. Quizzes belong to worker 3.
     * Instructor users are created here if they do not exist yet
     * (UserSeeder — worker 5 — uses the same emails, so this is idempotent).
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'برمجة', 'slug' => 'programming', 'description' => 'دورات البرمجة وتطوير البرمجيات', 'sort_order' => 1],
            ['name' => 'تصميم', 'slug' => 'design', 'description' => 'دورات التصميم وتجربة المستخدم', 'sort_order' => 2],
            ['name' => 'أعمال', 'slug' => 'business', 'description' => 'دورات الأعمال وريادة الأعمال', 'sort_order' => 3],
            ['name' => 'تسويق', 'slug' => 'marketing', 'description' => 'دورات التسويق الرقمي', 'sort_order' => 4],
        ];

        foreach ($categories as $category) {
            CourseCategory::firstOrCreate(['slug' => $category['slug']], $category);
        }

        $ahmed = $this->instructor('instructor@baraaapps.com', 'أحمد الشريف');
        $sara = $this->instructor('instructor2@baraaapps.com', 'سارة العتيبي');
        $mohammed = $this->instructor('instructor3@baraaapps.com', 'محمد القحطاني');

        // Course 1 — أساسيات لارافيل
        $laravel = $this->course([
            'instructor_id' => $ahmed->id,
            'category_id' => CourseCategory::where('slug', 'programming')->first()->id,
            'title' => 'أساسيات لارافيل',
            'slug' => 'laravel-basics',
            'description' => 'تعلّم إطار العمل لارافيل من الصفر حتى بناء تطبيق ويب كامل بالعربية.',
            'content' => 'دورة شاملة في لارافيل تغطي المسارات والتحكم وقوالب Blade وقواعد البيانات والهجرات، وتنتهي ببناء متجر مصغّر ونشره على الاستضافة.',
            'price' => 249,
            'level' => 'beginner',
            'duration_hours' => 12,
            'is_published' => true,
            'is_featured' => true,
            'meta_title' => 'أساسيات لارافيل — منصة براعة للتعلم',
            'meta_description' => 'تعلّم لارافيل من الصفر حتى بناء تطبيق ويب كامل ونشره.',
        ]);

        $this->sections($laravel, [
            'مقدمة',
            'الأساسيات',
            'المشروع النهائي',
        ]);

        // Course 2 — تصميم واجهات عربية
        $ui = $this->course([
            'instructor_id' => $sara->id,
            'category_id' => CourseCategory::where('slug', 'design')->first()->id,
            'title' => 'تصميم واجهات عربية',
            'slug' => 'arabic-ui-design',
            'description' => 'أسس تصميم واجهات عربية احترافية تدعم RTL وتجربة مستخدم ممتازة.',
            'content' => 'دورة عملية في تصميم الواجهات العربية: مبادئ التصميم، الألوان والخطوط العربية، أساسيات RTL، ومشروع تطبيقي كامل لتصميم صفحة رئيسية.',
            'price' => 199,
            'level' => 'intermediate',
            'duration_hours' => 9,
            'is_published' => true,
            'is_featured' => true,
            'meta_title' => 'تصميم واجهات عربية — منصة براعة للتعلم',
            'meta_description' => 'تعلّم تصميم واجهات عربية RTL احترافية من الأساس حتى المشروع التطبيقي.',
        ]);

        $this->sections($ui, [
            'أساسيات التصميم',
            'تصميم عربي RTL',
            'مشروع تطبيقي',
        ]);

        // Course 3 — التجارة الإلكترونية من الصفر (free)
        $ecommerce = $this->course([
            'instructor_id' => $mohammed->id,
            'category_id' => CourseCategory::where('slug', 'business')->first()->id,
            'title' => 'التجارة الإلكترونية من الصفر',
            'slug' => 'ecommerce-from-zero',
            'description' => 'ابدأ متجرك الإلكتروني خطوة بخطوة: اختيار المنتجات، إنشاء المتجر، واستقبال المدفوعات.',
            'content' => 'دورة مجانية للمبتدئين في التجارة الإلكترونية: ما هي التجارة الإلكترونية، اختيار المنتجات، إنشاء المتجر، وبوابات الدفع.',
            'price' => 0,
            'level' => 'beginner',
            'duration_hours' => 5,
            'is_published' => true,
            'is_featured' => false,
            'meta_title' => 'التجارة الإلكترونية من الصفر — منصة براعة للتعلم',
            'meta_description' => 'دورة مجانية لبدء متجرك الإلكتروني من الصفر.',
        ]);

        $this->sections($ecommerce, [
            'البداية',
            'المتجر والدفع',
        ]);

        // Course 4 — أساسيات التسويق الرقمي (draft / unpublished)
        $marketing = $this->course([
            'instructor_id' => $sara->id,
            'category_id' => CourseCategory::where('slug', 'marketing')->first()->id,
            'title' => 'أساسيات التسويق الرقمي',
            'slug' => 'digital-marketing-basics',
            'description' => 'مدخل شامل إلى التسويق الرقمي وقنواته وأدواته.',
            'content' => 'دورة تأسيسية في التسويق الرقمي: المفهوم، القنوات، والإعلانات المدفوعة وقياس النتائج.',
            'price' => 149,
            'level' => 'beginner',
            'duration_hours' => 7,
            'is_published' => false,
            'is_featured' => false,
            'meta_title' => 'أساسيات التسويق الرقمي — منصة براعة للتعلم',
            'meta_description' => 'مدخل شامل إلى التسويق الرقمي وقنواته.',
        ]);

        $this->sections($marketing, [
            'أساسيات التسويق',
        ]);
    }

    private function instructor(string $email, string $name): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('instructor123'),
                'role' => 'instructor',
                'email_verified_at' => now(),
            ]
        );
    }

    private function course(array $data): Course
    {
        return Course::firstOrCreate(['slug' => $data['slug']], $data);
    }

    /** @param string[] $titles */
    private function sections(Course $course, array $titles): void
    {
        foreach ($titles as $index => $title) {
            CourseSection::firstOrCreate(
                ['course_id' => $course->id, 'title' => $title],
                ['sort_order' => $index + 1]
            );
        }
    }
}
