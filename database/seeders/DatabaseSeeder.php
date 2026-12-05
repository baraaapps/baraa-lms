<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Users first — courses, quizzes and certificates depend on them.
        if (class_exists(UserSeeder::class)) {
            $this->call(UserSeeder::class);
        }

        if (class_exists(CourseSeeder::class)) {
            $this->call(CourseSeeder::class);
        }

        if (class_exists(LessonSeeder::class)) {
            $this->call(LessonSeeder::class);
        }

        if (class_exists(QuizSeeder::class)) {
            $this->call(QuizSeeder::class);
        }

        if (class_exists(CouponSeeder::class)) {
            $this->call(CouponSeeder::class);
        }

        if (class_exists(EnrollmentSeeder::class)) {
            $this->call(EnrollmentSeeder::class);
        }

        if (class_exists(CertificateSeeder::class)) {
            $this->call(CertificateSeeder::class);
        }

        // Platform settings (from config/lms.php defaults).
        Setting::set('site.name', config('lms.site_name'));
        Setting::set('site.description', config('lms.site_description'));
        Setting::set('site.vat_number', config('lms.vat_number'));
        Setting::set('site.currency', config('lms.currency'));
        Setting::set('site.platform_fee', config('lms.platform_fee'));
    }
}
