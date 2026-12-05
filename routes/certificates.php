<?php

use App\Http\Controllers\CertificateController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Public certificate verification (must come before /certificates/{certificate}).
Route::get('/certificates/verify/{code}', [CertificateController::class, 'verify'])
    ->name('certificates.verify');

Route::middleware('auth')->group(function () {
    // Certificate — owner, platform admin, or the course instructor only.
    Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])
        ->name('certificates.show');

    // Reviews — one review per student per course (resubmitting updates it).
    Route::post('/courses/{course}/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store');

    // Q&A on lessons.
    Route::post('/lessons/{lesson}/questions', [QuestionController::class, 'ask'])
        ->name('qa.ask');
    Route::post('/questions/{question}/answers', [QuestionController::class, 'answer'])
        ->name('qa.answer');
});
