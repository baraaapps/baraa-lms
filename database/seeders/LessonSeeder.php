<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

class LessonSeeder extends Seeder
{
    /**
     * Seeds lessons for the sections created by CourseSeeder.
     * Quizzes are NOT seeded here — they belong to worker 3.
     */
    public function run(): void
    {
        // Course 1 — أساسيات لارافيل
        $this->lessons('laravel-basics', 'مقدمة', [
            ['title' => 'ما هو لارافيل؟', 'type' => 'text', 'duration_minutes' => 15, 'is_free_preview' => true,
                'content' => "لارافيل هو إطار عمل PHP مفتوح المصدر يُستخدم لبناء تطبيقات الويب الحديثة.\n\nفي هذا الدرس نتعرّف على نشأة لارافيل، ولماذا أصبح الخيار الأول لكثير من المطوّرين، وأهم المزايا التي يقدّمها مثل نظام التوجيه (Routing)، وقوالب Blade، وEloquent لإدارة قواعد البيانات، ونظام الهجرات."],
            ['title' => 'تثبيت بيئة العمل', 'type' => 'video', 'duration_minutes' => 25, 'is_free_preview' => false,
                'content' => null],
        ]);

        $this->lessons('laravel-basics', 'الأساسيات', [
            ['title' => 'المسارات والتحكم', 'type' => 'video', 'duration_minutes' => 40, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'قوالب Blade', 'type' => 'video', 'duration_minutes' => 35, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'قواعد البيانات والهجرات', 'type' => 'text', 'duration_minutes' => 30, 'is_free_preview' => false,
                'content' => "الهجرات (Migrations) هي طريقة لارافيل لإدارة مخطط قاعدة البيانات عبر الكود.\n\nفي هذا الدرس نتعلّم إنشاء الهجرات، وتشغيلها، والتراجع عنها، وكتابة نماذج Eloquent وربطها بالجداول، ثم تنفيذ عمليات الإنشاء والقراءة والتحديث والحذف."],
        ]);

        $this->lessons('laravel-basics', 'المشروع النهائي', [
            ['title' => 'بناء متجر مصغّر', 'type' => 'video', 'duration_minutes' => 60, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'النشر على الاستضافة', 'type' => 'text', 'duration_minutes' => 25, 'is_free_preview' => false,
                'content' => "بعد اكتمال المتجر المصغّر، نتعلّم خطوات النشر على استضافة مشتركة.\n\nنغطّي تجهيز ملفات المشروع، وإعداد قاعدة البيانات، وتهيئة ملف البيئة، وربط النطاق، والتأكد من عمل التطبيق بعد النشر."],
        ]);

        // Course 2 — تصميم واجهات عربية
        $this->lessons('arabic-ui-design', 'أساسيات التصميم', [
            ['title' => 'مبادئ التصميم الجرافيكي', 'type' => 'text', 'duration_minutes' => 20, 'is_free_preview' => true,
                'content' => "التصميم الجيد يقوم على مبادئ ثابتة: التوازن، والتباين، والتسلسل البصري، والفراغ.\n\nفي هذا الدرس نتعرّف على هذه المبادئ مع أمثلة من واجهات عربية ناجحة، وكيف توجّه عين المستخدم نحو أهم العناصر في الصفحة."],
            ['title' => 'نظرية الألوان', 'type' => 'video', 'duration_minutes' => 30, 'is_free_preview' => false,
                'content' => null],
        ]);

        $this->lessons('arabic-ui-design', 'تصميم عربي RTL', [
            ['title' => 'أساسيات RTL', 'type' => 'video', 'duration_minutes' => 35, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'الخطوط العربية', 'type' => 'video', 'duration_minutes' => 25, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'اتجاه الكتابة والمحاذاة', 'type' => 'text', 'duration_minutes' => 20, 'is_free_preview' => false,
                'content' => "تصميم الواجهات العربية يتطلب فهماً عميقاً لاتجاه القراءة من اليمين إلى اليسار.\n\nنتعلّم في هذا الدرس قواعد المحاذاة، وعكس اتجاه الأيقونات والتنقّل، واستخدام خصائص CSS المنطقية بدلاً من الاتجاهات الثابتة."],
        ]);

        $this->lessons('arabic-ui-design', 'مشروع تطبيقي', [
            ['title' => 'تصميم صفحة رئيسية', 'type' => 'video', 'duration_minutes' => 50, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'تسليم المشروع', 'type' => 'text', 'duration_minutes' => 15, 'is_free_preview' => false,
                'content' => "في الدرس الأخير نراجع قائمة تحقق لتسليم المشروع: اتساق الألوان والخطوط، وسلامة اتجاه RTL، وتجربة الاستخدام على الجوال وسطح المكتب، وملفات التسليم النهائية."],
        ]);

        // Course 3 — التجارة الإلكترونية من الصفر (free)
        $this->lessons('ecommerce-from-zero', 'البداية', [
            ['title' => 'ما هي التجارة الإلكترونية؟', 'type' => 'text', 'duration_minutes' => 15, 'is_free_preview' => true,
                'content' => "التجارة الإلكترونية هي بيع المنتجات والخدمات عبر الإنترنت.\n\nنتعرّف في هذا الدرس على نماذج التجارة الإلكترونية المختلفة، وحجم السوق في السعودية والمنطقة، والخطوات الأولى لبدء متجرك الخاص دون رأس مال كبير."],
            ['title' => 'اختيار المنتجات', 'type' => 'video', 'duration_minutes' => 25, 'is_free_preview' => false,
                'content' => null],
        ]);

        $this->lessons('ecommerce-from-zero', 'المتجر والدفع', [
            ['title' => 'إنشاء المتجر', 'type' => 'video', 'duration_minutes' => 40, 'is_free_preview' => false,
                'content' => null],
            ['title' => 'بوابات الدفع', 'type' => 'text', 'duration_minutes' => 20, 'is_free_preview' => false,
                'content' => "بوابات الدفع هي الوسيط الذي يتيح لعملائك الدفع بالبطاقات والمحافظ الرقمية.\n\nنستعرض أشهر بوابات الدفع المتاحة في السعودية، وكيفية اختيار الأنسب لمتجرك، وخطوات الربط والتفعيل، ورسوم كل بوابة."],
        ]);

        // Course 4 — أساسيات التسويق الرقمي (draft)
        $this->lessons('digital-marketing-basics', 'أساسيات التسويق', [
            ['title' => 'ما هو التسويق الرقمي؟', 'type' => 'text', 'duration_minutes' => 15, 'is_free_preview' => true,
                'content' => "التسويق الرقمي هو الوصول إلى العملاء عبر القنوات الرقمية: محركات البحث، ووسائل التواصل، والبريد الإلكتروني.\n\nفي هذا الدرس نفهم الفرق بين التسويق التقليدي والرقمي، وأهم القنوات، وكيف تختار القناة المناسبة لمنتجك وجمهورك."],
            ['title' => 'قنوات التسويق', 'type' => 'video', 'duration_minutes' => 30, 'is_free_preview' => false,
                'content' => null],
        ]);
    }

    /** @param array<int, array{title:string,type:string,duration_minutes:int,is_free_preview:bool,content:?string}> $lessons */
    private function lessons(string $courseSlug, string $sectionTitle, array $lessons): void
    {
        $course = Course::where('slug', $courseSlug)->first();

        if (! $course) {
            return;
        }

        $section = CourseSection::where('course_id', $course->id)
            ->where('title', $sectionTitle)
            ->first();

        if (! $section) {
            return;
        }

        foreach ($lessons as $index => $lesson) {
            Lesson::firstOrCreate(
                ['section_id' => $section->id, 'title' => $lesson['title']],
                array_merge($lesson, ['sort_order' => $index + 1])
            );
        }
    }
}
