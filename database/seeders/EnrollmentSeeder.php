<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(EnrollmentService::class);

        $student = User::where('email', 'student@baraaapps.com')->first();
        $student2 = User::where('email', 'student2@baraaapps.com')->first();

        $laravel = Course::where('slug', 'laravel-basics')->first();
        $ecommerce = Course::where('slug', 'ecommerce-from-zero')->first();
        $design = Course::where('slug', 'arabic-ui-design')->first();

        // student@: Laravel (paid, mada) + e-commerce (free).
        if ($student && $laravel) {
            $service->enroll($student, $laravel, null, 'mada');
        }
        if ($student && $ecommerce) {
            $service->enroll($student, $ecommerce);
        }

        // student2@: UI design (paid, Apple Pay).
        if ($student2 && $design) {
            $service->enroll($student2, $design, null, 'apple_pay');
        }
    }
}
