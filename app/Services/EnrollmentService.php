<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function __construct(
        protected CouponService $coupons,
        protected PaymentService $payments,
        protected VatService $vat,
    ) {}

    /**
     * Enroll a user in a course.
     *
     * Free course → instant enrollment, no payment record.
     * Paid course → net/discount/VAT/gross computed, mock driver charged,
     * Enrollment + EnrollmentPayment (+ CouponUsage) created in ONE transaction.
     * Re-enrolling an already-enrolled user returns the existing enrollment
     * with no double charge.
     */
    public function enroll(User $user, Course $course, ?string $couponCode = null, string $paymentMethod = 'mada'): Enrollment
    {
        $existing = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing !== null && $existing->status !== 'cancelled') {
            return $existing;
        }

        $price = (float) $course->price;

        // Free course: instant enrollment, no payment, no coupon.
        if ($price <= 0) {
            return DB::transaction(function () use ($user, $course, $existing) {
                if ($existing !== null) {
                    $existing->update([
                        'status' => 'active',
                        'coupon_code' => null,
                        'net_amount' => 0,
                        'discount' => 0,
                        'vat_amount' => 0,
                        'total_amount' => 0,
                        'enrolled_at' => now(),
                    ]);

                    return $existing;
                }

                return Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'status' => 'active',
                    'coupon_code' => null,
                    'net_amount' => 0,
                    'discount' => 0,
                    'vat_amount' => 0,
                    'total_amount' => 0,
                    'enrolled_at' => now(),
                ]);
            });
        }

        // Paid course: validate the coupon BEFORE charging anything.
        $coupon = null;
        $discount = 0.0;
        $code = $couponCode !== null ? strtoupper(trim($couponCode)) : null;

        if ($code !== null && $code !== '') {
            $check = $this->coupons->validate($code, $course);

            if (! $check['valid']) {
                throw ValidationException::withMessages(['coupon_code' => $check['reason']]);
            }

            $coupon = $check['coupon'];
            $discount = $this->coupons->discountFor($coupon, $price);
        }

        $net = round(max(0.0, $price - $discount), 2);
        $vat = $this->vat::vatOnNet($net);
        $gross = round($net + $vat, 2);

        return DB::transaction(function () use ($user, $course, $coupon, $code, $discount, $net, $vat, $gross, $paymentMethod, $existing) {
            if ($existing !== null) {
                // Re-activating a cancelled enrollment: refresh amounts and charge again.
                $existing->update([
                    'status' => 'active',
                    'coupon_code' => $code,
                    'net_amount' => $net,
                    'discount' => $discount,
                    'vat_amount' => $vat,
                    'total_amount' => $gross,
                    'enrolled_at' => now(),
                ]);

                $enrollment = $existing;
            } else {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'status' => 'active',
                    'coupon_code' => $code,
                    'net_amount' => $net,
                    'discount' => $discount,
                    'vat_amount' => $vat,
                    'total_amount' => $gross,
                    'enrolled_at' => now(),
                ]);
            }

            $this->payments->pay($enrollment, $paymentMethod);

            if ($coupon !== null) {
                $this->coupons->apply($coupon, $enrollment);
            }

            return $enrollment->refresh();
        });
    }

    public function isEnrolled(User $user, Course $course): bool
    {
        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();
    }

    public function canAccessLesson(User $user, Lesson $lesson): bool
    {
        if ($lesson->is_free_preview) {
            return true;
        }

        $course = $lesson->section?->course;

        if ($course === null) {
            return false;
        }

        if ($this->isAdmin($user) || (int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        return $this->isEnrolled($user, $course);
    }

    /**
     * Role helpers live on the User model (worker 5); fall back to the
     * raw `role` attribute so this service works before that lands.
     */
    protected function isAdmin(User $user): bool
    {
        if (method_exists($user, 'isAdmin')) {
            return $user->isAdmin();
        }

        return ($user->getAttribute('role') ?? 'student') === 'admin';
    }
}
