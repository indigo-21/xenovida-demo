<?php

use App\Http\Controllers\BodyCompositionController;
use App\Http\Controllers\EssentialSheetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileeBodyCompositionController;
use App\Http\Controllers\ProfileeController;
use App\Http\Controllers\ProfileeEssentialReportController;
use App\Http\Controllers\ProfileeMeasurementController;
use App\Http\Controllers\ProfileeQuestionnaireController;
use App\Http\Controllers\ProgressSheetController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserLevelController;
use Illuminate\Support\Facades\Route;

// Public website (resources/views/public).
Route::view('/', 'public.index')->name('home');
Route::view('/athletes', 'public.athletes')->name('athletes');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Public demo — intentionally accessible without authentication.
Route::get('/demo', [BodyCompositionController::class, 'show'])->name('demo');
Route::post('/demo/body-composition', [BodyCompositionController::class, 'store'])
    ->name('demo.body-composition.store');
Route::post('/demo/essential-sheet', [EssentialSheetController::class, 'store'])
    ->name('demo.essential-sheet.store');
Route::post('/demo/progress-sheet', [ProgressSheetController::class, 'store'])
    ->name('demo.progress-sheet.store');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('user', UserController::class);
    Route::resource('user-level', UserLevelController::class);
    Route::resource('profilee', ProfileeController::class);

    // Assessment workflow: questionnaires -> measurement -> body composition.
    Route::prefix('profilee/{profilee}')->name('profilee.')->scopeBindings()->group(function () {
        Route::post('questionnaire/{type}', [ProfileeQuestionnaireController::class, 'store'])->name('questionnaire.store');

        Route::post('body-composition', [ProfileeBodyCompositionController::class, 'store'])->name('body-composition.store');
        Route::put('body-composition/{bodyComposition}', [ProfileeBodyCompositionController::class, 'update'])->name('body-composition.update');
        Route::delete('body-composition/{bodyComposition}', [ProfileeBodyCompositionController::class, 'destroy'])->name('body-composition.destroy');

        Route::post('measurement', [ProfileeMeasurementController::class, 'store'])->name('measurement.store');
        Route::put('measurement/{measurement}', [ProfileeMeasurementController::class, 'update'])->name('measurement.update');
        Route::delete('measurement/{measurement}', [ProfileeMeasurementController::class, 'destroy'])->name('measurement.destroy');

        // Essential+ Report (third-party API): generate, review and download.
        Route::post('essential-report', [ProfileeEssentialReportController::class, 'store'])->name('essential-report.store');
        Route::get('essential-report/{essentialReport}', [ProfileeEssentialReportController::class, 'show'])->name('essential-report.show');
        Route::get('essential-report/{essentialReport}/download', [ProfileeEssentialReportController::class, 'download'])->name('essential-report.download');
    });
});

require __DIR__.'/auth.php';
