<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\EnrollmentPayment;
use App\Services\CouponService;
use App\Services\EnrollmentService;
use App\Services\PaymentService;
use App\Services\VatService;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class EnrollmentTest extends EnrollmentTestBase
{
    protected function service(): EnrollmentService
    {
        return new EnrollmentService(new CouponService, new PaymentService, new VatService);
    }

    /** Free enrollment is instant, amounts are zero, no payment record. */
    public function test_free_enrollment_is_instant_with_no_payment(): void
    {
        $enrollment = $this->service()->enroll($this->student, $this->freeCourse);

        $this->assertTrue($enrollment->exists);
        $this->assertSame('active', $enrollment->status);
        $this->assertEquals(0.0, (float) $enrollment->net_amount);
        $this->assertEquals(0.0, (float) $enrollment->discount);
        $this->assertEquals(0.0, (float) $enrollment->vat_amount);
        $this->assertEquals(0.0, (float) $enrollment->total_amount);
        $this->assertSame(0, EnrollmentPayment::where('enrollment_id', $enrollment->id)->count());
        $this->assertTrue($this->service()->isEnrolled($this->student, $this->freeCourse));
    }

    /** Paid enrollment totals: net 249 / VAT 37.35 / gross 286.35, mada payment. */
    public function test_paid_enrollment_totals_and_payment(): void
    {
        $enrollment = $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');

        $this->assertEquals(249.00, (float) $enrollment->net_amount);
        $this->assertEquals(0.0, (float) $enrollment->discount);
        $this->assertEquals(37.35, (float) $enrollment->vat_amount);
        $this->assertEquals(286.35, (float) $enrollment->total_amount);

        $payment = EnrollmentPayment::where('enrollment_id', $enrollment->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('mada', $payment->method);
        $this->assertSame('success', $payment->status);
        $this->assertEquals(286.35, (float) $payment->amount);
        $this->assertMatchesRegularExpression('/^PAY-MADA-[A-Z0-9]{8}$/', $payment->reference);
    }

    /** Percent coupon: 10% off 249 → discount 24.90, net 224.10, VAT 33.62, gross 257.72. */
    public function test_paid_enrollment_with_percent_coupon(): void
    {
        $this->makeCoupon(['code' => 'LEARN10', 'type' => 'percent', 'value' => 10]);

        $enrollment = $this->service()->enroll($this->student, $this->paidCourse, 'learn10', 'mada');

        $this->assertEquals(24.90, (float) $enrollment->discount);
        $this->assertEquals(224.10, (float) $enrollment->net_amount);
        $this->assertEquals(33.62, (float) $enrollment->vat_amount);
        $this->assertEquals(257.72, (float) $enrollment->total_amount);
        $this->assertSame('LEARN10', $enrollment->coupon_code);
        $this->assertSame(1, Coupon::where('code', 'LEARN10')->first()->used_count);
        $this->assertSame(1, $enrollment->couponUsages()->count());
    }

    /** Fixed coupon: 50 off 249 → net 199, VAT 29.85, gross 228.85. */
    public function test_paid_enrollment_with_fixed_coupon(): void
    {
        $this->makeCoupon(['code' => 'FIXED50', 'type' => 'fixed', 'value' => 50, 'min_price' => 200]);

        $enrollment = $this->service()->enroll($this->student, $this->paidCourse, 'FIXED50', 'apple_pay');

        $this->assertEquals(50.00, (float) $enrollment->discount);
        $this->assertEquals(199.00, (float) $enrollment->net_amount);
        $this->assertEquals(29.85, (float) $enrollment->vat_amount);
        $this->assertEquals(228.85, (float) $enrollment->total_amount);

        $payment = EnrollmentPayment::where('enrollment_id', $enrollment->id)->first();
        $this->assertMatchesRegularExpression('/^PAY-APPLEPAY-[A-Z0-9]{8}$/', $payment->reference);
    }

    /** Cash enrollment: payment recorded pending, enrollment still active. */
    public function test_cash_enrollment_payment_is_pending(): void
    {
        $enrollment = $this->service()->enroll($this->student, $this->paidCourse, null, 'cash');

        $this->assertSame('active', $enrollment->status);
        $payment = EnrollmentPayment::where('enrollment_id', $enrollment->id)->first();
        $this->assertSame('pending', $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-CASH-[A-Z0-9]{8}$/', $payment->reference);
    }

    /** Re-enrolling returns the existing enrollment — no double charge. */
    public function test_double_enrollment_charges_once(): void
    {
        $first = $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');
        $second = $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Enrollment::where('user_id', $this->student->id)->where('course_id', $this->paidCourse->id)->count());
        $this->assertSame(1, EnrollmentPayment::where('enrollment_id', $first->id)->count());
    }

    /** An invalid coupon aborts the enrollment — nothing is created. */
    public function test_invalid_coupon_blocks_enrollment(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->service()->enroll($this->student, $this->paidCourse, 'NOPE', 'mada');
        } finally {
            $this->assertSame(0, Enrollment::count());
            $this->assertSame(0, EnrollmentPayment::count());
        }
    }

    /** Enroll page: 200 for a logged-in user, 302 to login for a guest. */
    public function test_enroll_page_requires_auth_and_renders(): void
    {
        $this->get(route('enroll.show', $this->paidCourse))->assertRedirect(route('login'));

        $this->actingAs($this->student)
            ->get(route('enroll.show', $this->paidCourse))
            ->assertOk()
            ->assertSee('أساسيات لارافيل')
            ->assertSee('286.35'); // gross VAT-inclusive
    }

    /** Free course enroll page shows the free CTA and no price table. */
    public function test_free_course_enroll_page(): void
    {
        $this->actingAs($this->student)
            ->get(route('enroll.show', $this->freeCourse))
            ->assertOk()
            ->assertSee('مجانية');
    }

    /** Full HTTP flow: POST enroll → success page 200 with the reference. */
    public function test_http_enroll_flow_and_success_page(): void
    {
        $response = $this->actingAs($this->student)
            ->post(route('enroll.store', $this->paidCourse), ['payment_method' => 'mada']);

        $enrollment = Enrollment::first();
        $this->assertNotNull($enrollment);
        $response->assertRedirect(route('enroll.success', $enrollment));

        $this->actingAs($this->student)
            ->get(route('enroll.success', $enrollment))
            ->assertOk()
            ->assertSee('تم تسجيلك بنجاح')
            ->assertSee($enrollment->payments()->first()->reference);
    }

    /** Another student may not open someone else's success page. */
    public function test_success_page_forbidden_for_other_user(): void
    {
        $enrollment = $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');

        $this->actingAs($this->student2)
            ->get(route('enroll.success', $enrollment))
            ->assertForbidden();
    }

    /** Coupon apply endpoint: valid code sticks in session, invalid errors. */
    public function test_coupon_apply_endpoint(): void
    {
        $this->makeCoupon(['code' => 'LEARN10', 'type' => 'percent', 'value' => 10]);

        $this->actingAs($this->student)
            ->post(route('enroll.coupon.apply', $this->paidCourse), ['coupon_code' => 'LEARN10'])
            ->assertRedirect()
            ->assertSessionHas('coupon_code', 'LEARN10');

        // The enroll page then shows the discounted gross (257.72).
        $this->actingAs($this->student)
            ->get(route('enroll.show', $this->paidCourse))
            ->assertOk()
            ->assertSee('257.72');

        $this->actingAs($this->student)
            ->post(route('enroll.coupon.apply', $this->paidCourse), ['coupon_code' => 'WRONG'])
            ->assertSessionHasErrors('coupon_code');
    }

    /** My-courses and my-certificates pages render 200. */
    public function test_student_pages_render(): void
    {
        $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');

        $this->actingAs($this->student)
            ->get(route('student.courses'))
            ->assertOk()
            ->assertSee('أساسيات لارافيل');

        $this->actingAs($this->student)
            ->get(route('student.certificates'))
            ->assertOk()
            ->assertSee('شهاداتي');
    }

    // ---- Access control via the `enrolled` middleware ----

    protected function lessonRoute(\App\Models\Lesson $lesson): string
    {
        Route::get('/__test-lesson/{lesson}', fn () => response('lesson-ok'))
            ->middleware(['auth', 'enrolled']);

        return '/__test-lesson/'.$lesson->id;
    }

    public function test_non_enrolled_cannot_open_paid_lesson(): void
    {
        $url = $this->lessonRoute($this->paidLesson);

        $this->actingAs($this->student)
            ->get($url)
            ->assertRedirect('/courses/'.$this->paidCourse->slug)
            ->assertSessionHas('error');
    }

    public function test_enrolled_student_can_open_paid_lesson(): void
    {
        $this->service()->enroll($this->student, $this->paidCourse, null, 'mada');
        $url = $this->lessonRoute($this->paidLesson);

        $this->actingAs($this->student)->get($url)->assertOk()->assertSee('lesson-ok');
    }

    public function test_free_preview_open_without_enrollment(): void
    {
        $url = $this->lessonRoute($this->freeLesson);

        $this->actingAs($this->student)->get($url)->assertOk();
    }

    public function test_instructor_and_admin_can_open_paid_lesson(): void
    {
        $url = $this->lessonRoute($this->paidLesson);

        $this->actingAs($this->instructor)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_guest_is_redirected_to_login_by_enrolled_middleware(): void
    {
        $url = $this->lessonRoute($this->paidLesson);

        $this->get($url)->assertRedirect('/login');
    }
}
