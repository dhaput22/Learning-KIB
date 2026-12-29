<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\DictionaryController;
use App\Http\Controllers\Student\LearnController;
use App\Http\Controllers\Student\LessonController;
use App\Http\Controllers\Student\LessonFileController;
use App\Http\Controllers\Student\QuizController;
use App\Http\Controllers\Student\QuizDownloadController;
use App\Http\Controllers\Student\VocabularyController;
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

    Route::get('kosakata', VocabularyController::class)->name('vocabulary');
    // Dibatasi supaya kuota layanan kamus gratis tidak dihabiskan satu akun.
    Route::get('kamus', DictionaryController::class)->middleware('throttle:30,1')->name('dictionary');

    Route::get('kuis/{quiz}', [QuizController::class, 'show'])->name('quiz.show');
    Route::post('kuis/{quiz}', [QuizController::class, 'submit'])->name('quiz.submit')->middleware('throttle:20,1');
    Route::get('kuis/{quiz}/hasil/{attempt}', [QuizController::class, 'result'])->name('quiz.result');
    Route::get('kuis/{quiz}/unduh/{kind}', QuizDownloadController::class)
        ->whereIn('kind', ['soal', 'kunci'])
        ->middleware('throttle:20,1')
        ->name('quiz.download');
});

require __DIR__.'/settings.php';

// ---------- PWA ----------
// Tanpa sesi: isinya sama untuk semua orang dan disimpan di cache, jadi tidak boleh membawa cookie.
Route::withoutMiddleware('web')->group(function () {
    Route::view('offline', 'offline')->name('offline');

    // sw.js & manifest dibangun ke public/build; disajikan dari root supaya scope service worker "/".
    Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
    Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
});
