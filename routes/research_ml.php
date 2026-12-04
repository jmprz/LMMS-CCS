<?php

use App\Http\Controllers\LocalResearchMlController;
use App\Http\Middleware\EnsureLocalResearchDemo;
use Illuminate\Support\Facades\Route;

// Included inside the existing auth/verified/activated group. No production routes enabled.
Route::middleware(EnsureLocalResearchDemo::class)->prefix('local-research-ml')->name('research-ml.')->group(function () {
    Route::get('/', [LocalResearchMlController::class, 'index'])->name('index');
    Route::get('/analytics', [LocalResearchMlController::class, 'analytics'])->name('analytics');
    Route::get('/classes/{labSession}', [LocalResearchMlController::class, 'classroom'])->name('classroom');
    Route::post('/classes/{labSession}/evaluate-all', [LocalResearchMlController::class, 'evaluateAll'])->middleware('throttle:3,1')->name('evaluate-all');
    Route::get('/classes/{labSession}/my-status', [LocalResearchMlController::class, 'own'])->name('own');
    Route::post('/classes/{labSession}/my-status', [LocalResearchMlController::class, 'own'])->middleware('throttle:10,1')->name('own.evaluate');
    Route::get('/classes/{labSession}/students/{student}', [LocalResearchMlController::class, 'student'])->name('student');
    Route::get('/classes/{labSession}/students/{student}/indicators', [LocalResearchMlController::class, 'indicatorModal'])->name('student.indicators');
    Route::post('/classes/{labSession}/students/{student}', [LocalResearchMlController::class, 'student'])->middleware('throttle:10,1')->name('student.evaluate');
});
