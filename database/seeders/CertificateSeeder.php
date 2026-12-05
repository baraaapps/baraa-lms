<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Question;
use App\Models\Review;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CertificateSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('courses') || ! Schema::hasTable('users')) {
            return;
        }

        $student = User::where('email', 'student@baraaapps.com')->first();
        $student2 = User::where('email', 'student2@baraaapps.com')->first();
        $instructor = User::where('email', 'instructor@baraaapps.com')->first();

        $course1 = Course::where('title', 'أساسيات لارافيل')->first();
        $course2 = Course::where('title', 'تصميم واجهات عربية')->first();
        $course3 = Course::where('title', 'التجارة الإلكترونية من الصفر')->first();

        // --- Certificate: student@ completed course 3 and passed its final quiz.
        if ($student && $course3) {
            // Make sure the precondition the spec promises is actually in the
            // DB (worker 3's seeder plants the passed final-quiz attempt, but
            // not the lesson completions) so issue() can succeed honestly.
            if (Schema::hasTable('lesson_completions') && Schema::hasTable('lessons')) {
                $lessonIds = Lesson::whereIn(
                    'section_id',
                    CourseSection::where('course_id', $course3->id)->pluck('id')
                )->pluck('id');

                foreach ($lessonIds as $lessonId) {
                    LessonCompletion::firstOrCreate(
                        ['user_id' => $student->id, 'lesson_id' => $lessonId],
                        ['completed_at' => now()]
                    );
                }
            }

            $issued = app(CertificateService::class)->issue($student, $course3);

            // If the quiz attempts / lesson completions were not seeded yet
            // (worker 3's seeder), issue() returns null — create the row
            // directly with a valid code instead of skipping the certificate.
            if ($issued === null) {
                Certificate::firstOrCreate(
                    ['user_id' => $student->id, 'course_id' => $course3->id],
                    [
                        'code' => 'BARAA-CERT-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)),
                        'issued_at' => now(),
                    ]
                );
            }
        }

        // --- Reviews (2–3): course 1 five stars, course 2 four stars.
        $reviews = [
            [$student, $course1, 5, 'دورة ممتازة، الشرح واضح والتطبيق العملي مفيد جداً.'],
            [$student2, $course2, 4, 'دورة جيدة ومحتوى منظم، أتمنى إضافة أمثلة أكثر على تصميم المتاجر.'],
            [$student, $course3, 5, 'أفضل بداية عملية للتجارة الإلكترونية، أنصح بها.'],
        ];

        foreach ($reviews as [$user, $course, $rating, $body]) {
            if ($user && $course) {
                Review::updateOrCreate(
                    ['user_id' => $user->id, 'course_id' => $course->id],
                    ['rating' => $rating, 'body' => $body]
                );
            }
        }

        // --- Q&A threads (2) on lessons of course 1.
        if ($course1 && $student && $student2 && $instructor) {
            $lessons = Lesson::whereIn(
                'section_id',
                CourseSection::where('course_id', $course1->id)->pluck('id')
            )->orderBy('id')->get();

            if ($lessons->count() >= 2) {
                $q1 = Question::firstOrCreate(
                    ['lesson_id' => $lessons[0]->id, 'user_id' => $student->id],
                    ['body' => 'هل أحتاج خبرة سابقة في PHP قبل البدء بهذه الدورة؟']
                );
                Answer::firstOrCreate(
                    ['question_id' => $q1->id, 'user_id' => $instructor->id],
                    ['body' => 'لا، الدورة تبدأ من الصفر، لكن معرفة أساسية بـ PHP ستساعدك على التقدم بشكل أسرع.', 'is_instructor' => true]
                );

                $q2 = Question::firstOrCreate(
                    ['lesson_id' => $lessons[1]->id, 'user_id' => $student2->id],
                    ['body' => 'هل يمكن تثبيت بيئة العمل على ويندوز أم أحتاج نظام لينكس؟']
                );
                Answer::firstOrCreate(
                    ['question_id' => $q2->id, 'user_id' => $student->id],
                    ['body' => 'نعم، يمكن تثبيتها على ويندوز باستخدام Laravel Herd أو WSL.', 'is_instructor' => false]
                );
            }
        }
    }
}
