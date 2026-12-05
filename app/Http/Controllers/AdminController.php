<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    public function dashboard()
    {
        $revenue = 0;
        $enrollmentsCount = 0;
        $topCourses = collect();

        if (Schema::hasTable('enrollments')) {
            $revenue = (float) \DB::table('enrollments')->sum('total_amount');
            $enrollmentsCount = (int) \DB::table('enrollments')->count();
        }

        if (Schema::hasTable('courses') && Schema::hasTable('enrollments')) {
            $topCourses = \DB::table('courses')
                ->leftJoin('enrollments', 'courses.id', '=', 'enrollments.course_id')
                ->select('courses.id', 'courses.title', 'courses.slug', 'courses.price', \DB::raw('COUNT(enrollments.id) as enrollments_count'))
                ->groupBy('courses.id', 'courses.title', 'courses.slug', 'courses.price')
                ->orderByDesc('enrollments_count')
                ->limit(5)
                ->get();
        }

        $studentsCount = User::where('role', 'student')->count();
        $coursesCount = Schema::hasTable('courses') ? (int) \DB::table('courses')->count() : 0;
        $instructorsCount = User::where('role', 'instructor')->count();

        return view('admin.dashboard', compact(
            'revenue', 'enrollmentsCount', 'studentsCount',
            'coursesCount', 'instructorsCount', 'topCourses'
        ));
    }

    public function students()
    {
        $students = User::where('role', 'student')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.students', compact('students'));
    }

    public function payments()
    {
        $payments = collect();

        if (Schema::hasTable('enrollment_payments')) {
            $payments = \DB::table('enrollment_payments')
                ->join('enrollments', 'enrollment_payments.enrollment_id', '=', 'enrollments.id')
                ->join('users', 'enrollments.user_id', '=', 'users.id')
                ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                ->select(
                    'enrollment_payments.*',
                    'users.name as student_name',
                    'courses.title as course_title'
                )
                ->orderByDesc('enrollment_payments.created_at')
                ->paginate(20);
        }

        return view('admin.payments', compact('payments'));
    }

    public function coupons()
    {
        $coupons = collect();

        if (Schema::hasTable('coupons')) {
            $coupons = \DB::table('coupons')->orderByDesc('created_at')->paginate(20);
        }

        return view('admin.coupons', compact('coupons'));
    }

    public function settings()
    {
        $settings = [
            'site.name' => Setting::get('site.name', config('lms.site_name')),
            'site.description' => Setting::get('site.description', config('lms.site_description')),
            'site.vat_number' => Setting::get('site.vat_number', config('lms.vat_number')),
            'site.currency' => Setting::get('site.currency', config('lms.currency')),
            'site.platform_fee' => Setting::get('site.platform_fee', config('lms.platform_fee')),
        ];

        return view('admin.settings', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:1000'],
            'site_vat_number' => ['required', 'string', 'max:50'],
            'site_currency' => ['required', 'string', 'max:10'],
            'site_platform_fee' => ['required', 'numeric', 'min:0'],
        ], [
            'site_name.required' => 'اسم المنصة مطلوب.',
            'site_vat_number.required' => 'الرقم الضريبي مطلوب.',
        ]);

        Setting::set('site.name', $data['site_name']);
        Setting::set('site.description', $data['site_description'] ?? '');
        Setting::set('site.vat_number', $data['site_vat_number']);
        Setting::set('site.currency', $data['site_currency']);
        Setting::set('site.platform_fee', $data['site_platform_fee']);

        return redirect()->route('admin.settings')
            ->with('success', 'تم حفظ الإعدادات بنجاح.');
    }
}
