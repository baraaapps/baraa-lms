<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Services\CouponService;
use App\Services\EnrollmentService;
use App\Services\VatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class EnrollmentController extends Controller
{
    public function __construct(
        protected EnrollmentService $enrollments,
        protected CouponService $coupons,
    ) {}

    /** Checkout page for a course. */
    public function show(Course $course, Request $request)
    {
        $user = $request->user();

        if ($this->enrollments->isEnrolled($user, $course)) {
            if (Route::has('learn.show')) {
                return redirect()->route('learn.show', ['course' => $course->id])
                    ->with('success', 'أنت مسجّل في هذه الدورة بالفعل.');
            }

            return redirect()->route('student.courses')
                ->with('success', 'أنت مسجّل في هذه الدورة بالفعل.');
        }

        $price = (float) $course->price;
        $coupon = null;
        $discount = 0.0;

        $code = $request->session()->get('coupon_code');
        if ($code) {
            $check = $this->coupons->validate($code, $course);
            if ($check['valid']) {
                $coupon = $check['coupon'];
                $discount = $this->coupons->discountFor($coupon, $price);
            } else {
                $request->session()->forget('coupon_code');
            }
        }

        $net = round(max(0.0, $price - $discount), 2);
        $vat = VatService::vatOnNet($net);
        $gross = round($net + $vat, 2);

        return view('enroll.show', compact('course', 'price', 'coupon', 'discount', 'net', 'vat', 'gross'));
    }

    /** Process the enrollment (free or paid). */
    public function store(Course $course, Request $request)
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'in:mada,apple_pay,cash'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $enrollment = $this->enrollments->enroll(
            $request->user(),
            $course,
            $validated['coupon_code'] ?? $request->session()->get('coupon_code'),
            $validated['payment_method'] ?? 'mada',
        );

        $request->session()->forget('coupon_code');

        return redirect()->route('enroll.success', $enrollment)
            ->with('success', 'تم تسجيلك في الدورة بنجاح.');
    }

    /** Payment/enrollment success page. */
    public function success(Enrollment $enrollment, Request $request)
    {
        $user = $request->user();

        if ((int) $enrollment->user_id !== (int) $user->id
            && ($user->getAttribute('role') ?? 'student') !== 'admin') {
            abort(403, 'لا يمكنك عرض هذه الصفحة.');
        }

        $enrollment->loadMissing(['course', 'payments']);

        return view('enroll.success', compact('enrollment'));
    }

    /** Student's enrolled courses. */
    public function myCourses(Request $request)
    {
        $enrollments = Enrollment::with('course')
            ->where('user_id', $request->user()->id)
            ->latest('enrolled_at')
            ->get();

        return view('student.my-courses', compact('enrollments'));
    }

    /** Student's certificates list (Certificate data is worker 4's model). */
    public function myCertificates(Request $request)
    {
        $certificates = collect();

        if (class_exists(\App\Models\Certificate::class)) {
            $certificates = \App\Models\Certificate::with('course')
                ->where('user_id', $request->user()->id)
                ->latest('issued_at')
                ->get();
        }

        return view('student.certificates', compact('certificates'));
    }
}
