<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EnrollmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/courses/{course}/enroll', [EnrollmentController::class, 'show'])->name('enroll.show');
    Route::post('/courses/{course}/enroll', [EnrollmentController::class, 'store'])->name('enroll.store');
    Route::post('/courses/{course}/coupon', [CheckoutController::class, 'applyCoupon'])->name('enroll.coupon.apply');
    Route::post('/courses/{course}/coupon/remove', [CheckoutController::class, 'removeCoupon'])->name('enroll.coupon.remove');
    Route::get('/enrollments/{enrollment}/success', [EnrollmentController::class, 'success'])->name('enroll.success');
    Route::get('/my-courses', [EnrollmentController::class, 'myCourses'])->name('student.courses');
    Route::get('/my-certificates', [EnrollmentController::class, 'myCertificates'])->name('student.certificates');
});
