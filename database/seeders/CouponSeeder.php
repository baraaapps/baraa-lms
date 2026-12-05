<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Course;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $laravel = Course::where('slug', 'laravel-basics')->first();

        Coupon::firstOrCreate(
            ['code' => 'LEARN10'],
            ['type' => 'percent', 'value' => 10, 'min_price' => 0, 'course_id' => null, 'is_active' => true]
        );

        Coupon::firstOrCreate(
            ['code' => 'LARAVEL20'],
            ['type' => 'percent', 'value' => 20, 'min_price' => 0, 'course_id' => $laravel?->id, 'is_active' => true]
        );

        Coupon::firstOrCreate(
            ['code' => 'FIXED50'],
            ['type' => 'fixed', 'value' => 50, 'min_price' => 200, 'course_id' => null, 'is_active' => true]
        );
    }
}
