<?php

use App\Http\Controllers\BucketNoteController;
use App\Http\Controllers\CdnPictureController;
use App\Http\Controllers\DemoEmailController;
use App\Http\Controllers\DemoJobController;
use App\Http\Controllers\FailureController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\LogEntryController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StorageNoteController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

// The whole demo needs a sign-in. To open it to everyone, remove only this middleware...
Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/api/version', fn () => ['laravel' => app()->version(), 'php' => PHP_VERSION]);

    // Every button is limited per account and for everyone together.
    Route::prefix('demo')->middleware('throttle:demo-buttons')->group(function () {
        Route::post('/visits', [VisitController::class, 'store']);
        Route::post('/log-entries', [LogEntryController::class, 'store']);
        Route::post('/jobs', [DemoJobController::class, 'store']);
        Route::post('/jobs/failing', [DemoJobController::class, 'storeFailing']);
        Route::post('/storage-notes', [StorageNoteController::class, 'store']);
        Route::post('/bucket-notes', [BucketNoteController::class, 'store']);
        Route::post('/cdn-pictures', [CdnPictureController::class, 'store']);
        Route::post('/emails', [DemoEmailController::class, 'store']);
        Route::post('/live-updates', [LiveUpdateController::class, 'store']);
        Route::post('/failures', [FailureController::class, 'store']);
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login');
});
Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

Route::get('/set-password', [PasswordController::class, 'edit'])->name('passwords.edit');
Route::post('/set-password', [PasswordController::class, 'update'])->middleware('throttle:set-password');
