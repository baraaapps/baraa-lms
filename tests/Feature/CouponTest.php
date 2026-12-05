<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Services\CouponService;
use App\Services\EnrollmentService;
use App\Services\PaymentService;
use App\Services\VatService;
use Illuminate\Validation\ValidationException;

class CouponTest extends EnrollmentTestBase
{
    protected function service(): CouponService
    {
        return new CouponService;
    }

    public function test_percent_discount_is_on_net_price(): void
    {
        $coupon = $this->makeCoupon(['type' => 'percent', 'value' => 10]);

        $this->assertEquals(24.90, $this->service()->discountFor($coupon, 249.00));
        $this->assertEquals(0.0, $this->service()->discountFor($coupon, 0.0));
    }

    public function test_fixed_discount_is_capped_at_net_price(): void
    {
        $coupon = $this->makeCoupon(['type' => 'fixed', 'value' => 500]);

        $this->assertEquals(249.00, $this->service()->discountFor($coupon, 249.00));
        $this->assertEquals(50.00, $this->service()->discountFor(
            $this->makeCoupon(['code' => 'F50', 'type' => 'fixed', 'value' => 50]),
            249.00
        ));
    }

    public function test_validate_accepts_a_valid_coupon(): void
    {
        $coupon = $this->makeCoupon();

        $result = $this->service()->validate('learn10', $this->paidCourse);

        $this->assertTrue($result['valid']);
        $this->assertNull($result['reason']);
        $this->assertSame($coupon->id, $result['coupon']->id);
    }

    public function test_validate_rejects_unknown_code(): void
    {
        $result = $this->service()->validate('NOPE', $this->paidCourse);

        $this->assertFalse($result['valid']);
        $this->assertNull($result['coupon']);
    }

    public function test_validate_rejects_expired_coupon(): void
    {
        $this->makeCoupon(['expires_at' => now()->subDay()]);

        $result = $this->service()->validate('LEARN10', $this->paidCourse);

        $this->assertFalse($result['valid']);
        $this->assertSame('الكوبون منتهي الصلاحية', $result['reason']);
    }

    public function test_validate_rejects_not_yet_started_coupon(): void
    {
        $this->makeCoupon(['starts_at' => now()->addDay()]);

        $result = $this->service()->validate('LEARN10', $this->paidCourse);

        $this->assertFalse($result['valid']);
    }

    public function test_validate_rejects_inactive_coupon(): void
    {
        $this->makeCoupon(['is_active' => false]);

        $this->assertFalse($this->service()->validate('LEARN10', $this->paidCourse)['valid']);
    }

    public function test_validate_rejects_coupon_when_usage_limit_reached(): void
    {
        $this->makeCoupon(['usage_limit' => 1, 'used_count' => 1]);

        $result = $this->service()->validate('LEARN10', $this->paidCourse);

        $this->assertFalse($result['valid']);
    }

    public function test_validate_rejects_course_scoped_coupon_for_other_course(): void
    {
        $this->makeCoupon(['code' => 'LARAVEL20', 'type' => 'percent', 'value' => 20, 'course_id' => $this->paidCourse->id]);

        $this->assertTrue($this->service()->validate('LARAVEL20', $this->paidCourse)['valid']);
        $this->assertFalse($this->service()->validate('LARAVEL20', $this->freeCourse)['valid']);
    }

    public function test_validate_rejects_coupon_below_min_price(): void
    {
        $this->makeCoupon(['code' => 'FIXED50', 'type' => 'fixed', 'value' => 50, 'min_price' => 200]);

        $this->assertTrue($this->service()->validate('FIXED50', $this->paidCourse)['valid']);
        // Free course price (0) is below the 200 minimum.
        $this->assertFalse($this->service()->validate('FIXED50', $this->freeCourse)['valid']);
    }

    /** Usage limit is enforced at enrollment time, not just in validate(). */
    public function test_usage_limit_enforced_on_enrollment(): void
    {
        $this->makeCoupon(['usage_limit' => 1]);

        $enroll = new EnrollmentService(new CouponService, new PaymentService, new VatService);
        $enroll->enroll($this->student, $this->paidCourse, 'LEARN10', 'mada');

        $this->assertSame(1, Coupon::where('code', 'LEARN10')->first()->used_count);

        $this->expectException(ValidationException::class);
        $enroll->enroll($this->student2, $this->paidCourse, 'LEARN10', 'mada');
    }

    /** apply() increments used_count and writes a CouponUsage row. */
    public function test_apply_records_usage(): void
    {
        $coupon = $this->makeCoupon();

        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->paidCourse->id,
            'status' => 'active',
            'coupon_code' => 'LEARN10',
            'net_amount' => 224.10,
            'discount' => 24.90,
            'vat_amount' => 33.62,
            'total_amount' => 257.72,
            'enrolled_at' => now(),
        ]);

        $this->service()->apply($coupon, $enrollment);

        $this->assertSame(1, $coupon->fresh()->used_count);
        $usage = $enrollment->couponUsages()->first();
        $this->assertNotNull($usage);
        $this->assertSame($coupon->id, $usage->coupon_id);
        $this->assertEquals(24.90, (float) $usage->discount_amount);
    }
}
