<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\LearnController;
use App\Http\Controllers\Student\LessonController;
use App\Http\Controllers\Student\LessonFileController;
use App\Http\Controllers\Student\QuizController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Guru & admin diarahkan ke panel /admin dari sini.
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('belajar', [LearnController::class, 'index'])->name('learn.index');
    Route::get('belajar/unit/{unit}', [LearnController::class, 'unit'])->name('learn.unit');
    Route::get('belajar/lesson/{lesson}', [LessonController::class, 'show'])->name('learn.lesson');
    Route::post('belajar/lesson/{lesson}/selesai', [LessonController::class, 'complete'])->name('learn.complete');
    Route::get('belajar/lesson/{lesson}/pdf/{block}', [LessonFileController::class, 'pdf'])->name('learn.pdf');

    Route::get('kuis/{quiz}', [QuizController::class, 'show'])->name('quiz.show');
    Route::post('kuis/{quiz}', [QuizController::class, 'submit'])->name('quiz.submit')->middleware('throttle:20,1');
    Route::get('kuis/{quiz}/hasil/{attempt}', [QuizController::class, 'result'])->name('quiz.result');
});

require __DIR__.'/settings.php';

// ---------- PWA ----------
Route::view('offline', 'offline')->name('offline');

// sw.js & manifest dibangun ke public/build; disajikan dari root supaya scope service worker "/".
Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
