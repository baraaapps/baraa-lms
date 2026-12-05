<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\CouponService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(protected CouponService $coupons) {}

    /** Validate a coupon code and keep it in the session for checkout. */
    public function applyCoupon(Course $course, Request $request)
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        $check = $this->coupons->validate($validated['coupon_code'], $course);

        if (! $check['valid']) {
            return back()->withErrors(['coupon_code' => $check['reason']])->withInput();
        }

        $request->session()->put('coupon_code', $check['coupon']->code);

        return back()->with('success', 'تم تطبيق الكوبون '.$check['coupon']->code.' بنجاح.');
    }

    /** Remove the applied coupon from the checkout session. */
    public function removeCoupon(Course $course, Request $request)
    {
        $request->session()->forget('coupon_code');

        return back()->with('success', 'تم إزالة الكوبون.');
    }
}
