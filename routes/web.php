<?php

use App\Http\Controllers\Web\Auth\EmailVerificationController;
use App\Http\Controllers\Web\Auth\PasswordResetController;
use App\Http\Controllers\Web\Auth\RestoreAccountController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web')->group(function () {
    Route::get('/login', fn () => redirect('/'))->name('login')->middleware('throttle:few-requests');

    Route::view('/', 'welcome');

    // Legal
    Route::view('/privacy-policy', 'legal.privacy-policy');
    Route::view('/terms-of-service', 'legal.terms-of-service');

    // Restore account (browser page for email link; no auth required)
    Route::get('/account/restore', [RestoreAccountController::class, 'show'])->name('account.restore');
    Route::post('/account/restore', [RestoreAccountController::class, 'store'])
        ->middleware('throttle:auth-attempts')
        ->name('account.restore.store');

    // Password reset
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'show'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:auth-attempts')
        ->name('password.update');

    // Email verification
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed:relative')
        ->name('verification.verify');
});
