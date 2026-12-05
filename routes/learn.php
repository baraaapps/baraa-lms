<?php

use App\Http\Controllers\LearnController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

// Learning + quizzes. `enrolled` (worker 2) guards lesson access — free
// preview OR enrolled OR course instructor OR admin; it passes through when
// a route has no {lesson} parameter. Controllers keep their own guards as
// well (learn.show resolves the resume lesson itself; quiz access is
// checked in QuizController).
Route::middleware('auth')->group(function () {
    Route::get('/learn/{course}/{lesson?}', [LearnController::class, 'show'])
        ->middleware('enrolled')
        ->name('learn.show');
    Route::post('/learn/{lesson}/complete', [LearnController::class, 'complete'])
        ->middleware('enrolled')
        ->name('learn.complete');

    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::post('/quizzes/{quiz}/submit', [QuizController::class, 'submit'])->name('quizzes.submit');
    Route::get('/quizzes/{quiz}/results/{attempt}', [QuizController::class, 'results'])->name('quizzes.results');
});
