<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'مدير المنصة',
                'email' => 'admin@baraaapps.com',
                'password' => 'admin123',
                'role' => 'admin',
            ],
            [
                'name' => 'أحمد الشريف',
                'email' => 'instructor@baraaapps.com',
                'password' => 'instructor123',
                'role' => 'instructor',
            ],
            [
                'name' => 'سارة العتيبي',
                'email' => 'instructor2@baraaapps.com',
                'password' => 'instructor123',
                'role' => 'instructor',
            ],
            [
                'name' => 'محمد القحطاني',
                'email' => 'student@baraaapps.com',
                'password' => 'student123',
                'role' => 'student',
            ],
            [
                'name' => 'نورة السالم',
                'email' => 'student2@baraaapps.com',
                'password' => 'student123',
                'role' => 'student',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'role' => $data['role'],
                ]
            );
        }
    }
}
