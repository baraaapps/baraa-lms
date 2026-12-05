<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;

class CouponService
{
    /**
     * @return array{valid: bool, reason: ?string, coupon: ?Coupon}
     */
    public function validate(string $code, Course $course): array
    {
        $code = strtoupper(trim($code));

        $coupon = Coupon::where('code', $code)->first();

        if ($coupon === null) {
            return ['valid' => false, 'reason' => 'الكوبون غير موجود', 'coupon' => null];
        }

        if (! $coupon->is_active) {
            return ['valid' => false, 'reason' => 'الكوبون غير مفعّل', 'coupon' => null];
        }

        if ($coupon->starts_at !== null && now()->lt($coupon->starts_at)) {
            return ['valid' => false, 'reason' => 'الكوبون لم يبدأ بعد', 'coupon' => null];
        }

        if ($coupon->isExpired()) {
            return ['valid' => false, 'reason' => 'الكوبون منتهي الصلاحية', 'coupon' => null];
        }

        if ($coupon->isUsageLimitReached()) {
            return ['valid' => false, 'reason' => 'تم استنفاد عدد مرات استخدام هذا الكوبون', 'coupon' => null];
        }

        if ($coupon->course_id !== null && (int) $coupon->course_id !== (int) $course->id) {
            return ['valid' => false, 'reason' => 'هذا الكوبون غير صالح لهذه الدورة', 'coupon' => null];
        }

        if ((float) $course->price < (float) $coupon->min_price) {
            return ['valid' => false, 'reason' => 'سعر الدورة أقل من الحد الأدنى المطلوب لهذا الكوبون', 'coupon' => null];
        }

        return ['valid' => true, 'reason' => null, 'coupon' => $coupon];
    }

    /** Percent applies to the net price; fixed subtracts from net (never below 0). */
    public function discountFor(Coupon $coupon, float $netPrice): float
    {
        $netPrice = max(0.0, $netPrice);

        if ($coupon->type === 'percent') {
            return round(min($netPrice, $netPrice * ((float) $coupon->value / 100)), 2);
        }

        return round(min($netPrice, (float) $coupon->value), 2);
    }

    /**
     * Record one use of the coupon for this enrollment.
     * Call inside the enrollment transaction (EnrollmentService owns the call site).
     */
    public function apply(Coupon $coupon, Enrollment $enrollment): void
    {
        $coupon->increment('used_count');

        $enrollment->couponUsages()->create([
            'coupon_id' => $coupon->id,
            'user_id' => $enrollment->user_id,
            'discount_amount' => $enrollment->discount,
            'used_at' => now(),
        ]);
    }
}
