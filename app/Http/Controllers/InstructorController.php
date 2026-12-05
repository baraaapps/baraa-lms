<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class InstructorController extends Controller
{
    public function dashboard()
    {
        $instructor = auth()->user();
        $myCourses = collect();
        $studentsCount = 0;
        $earnings = 0;

        if (Schema::hasTable('courses')) {
            // Prefer Eloquent models so route-model-binding URL generation
            // (e.g. instructor.courses.edit) works; fall back to raw rows
            // if worker 1's Course model is not present yet.
            if (class_exists(\App\Models\Course::class)) {
                $myCourses = \App\Models\Course::where('instructor_id', $instructor->id)
                    ->orderByDesc('created_at')
                    ->get();
            } else {
                $myCourses = \DB::table('courses')
                    ->where('instructor_id', $instructor->id)
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        if (Schema::hasTable('enrollments') && Schema::hasTable('courses')) {
            $studentsCount = (int) \DB::table('enrollments')
                ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                ->where('courses.instructor_id', $instructor->id)
                ->distinct('enrollments.user_id')
                ->count('enrollments.user_id');

            $earnings = (float) \DB::table('enrollments')
                ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                ->where('courses.instructor_id', $instructor->id)
                ->sum('enrollments.total_amount');
        }

        return view('instructor.dashboard', compact('myCourses', 'studentsCount', 'earnings'));
    }

    public function students()
    {
        $instructor = auth()->user();
        $students = collect();

        if (Schema::hasTable('enrollments') && Schema::hasTable('courses')) {
            $students = \DB::table('enrollments')
                ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                ->join('users', 'enrollments.user_id', '=', 'users.id')
                ->where('courses.instructor_id', $instructor->id)
                ->select(
                    'users.id as student_id',
                    'users.name as student_name',
                    'users.email as student_email',
                    'courses.title as course_title',
                    'enrollments.enrolled_at',
                    'enrollments.status'
                )
                ->orderByDesc('enrollments.enrolled_at')
                ->paginate(20);
        }

        return view('instructor.students', compact('students'));
    }

    public function earnings()
    {
        $instructor = auth()->user();
        $perCourse = collect();
        $totalEarnings = 0;
        $totalEnrollments = 0;

        if (Schema::hasTable('enrollments') && Schema::hasTable('courses')) {
            $perCourse = \DB::table('courses')
                ->leftJoin('enrollments', 'courses.id', '=', 'enrollments.course_id')
                ->where('courses.instructor_id', $instructor->id)
                ->select(
                    'courses.id', 'courses.title', 'courses.slug', 'courses.price',
                    \DB::raw('COUNT(enrollments.id) as enrollments_count'),
                    \DB::raw('COALESCE(SUM(enrollments.total_amount), 0) as earnings')
                )
                ->groupBy('courses.id', 'courses.title', 'courses.slug', 'courses.price')
                ->orderByDesc('earnings')
                ->get();

            $totalEarnings = (float) $perCourse->sum('earnings');
            $totalEnrollments = (int) $perCourse->sum('enrollments_count');
        }

        $platformFee = (float) config('lms.platform_fee', 0);

        return view('instructor.earnings', compact(
            'perCourse', 'totalEarnings', 'totalEnrollments', 'platformFee'
        ));
    }
}
