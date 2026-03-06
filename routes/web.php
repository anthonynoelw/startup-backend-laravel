<?php

use App\Http\Controllers\RestoreAccountController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web')->group(function () {
    Route::get('/login', fn () => redirect('/'))->name('login')->middleware('throttle:few-requests');
    Route::get('/', function () {
        return view('welcome');
    });

    // Restore account (browser page for email link; no auth required)
    Route::get('/account/restore', [RestoreAccountController::class, 'show'])->name('account.restore');
    Route::post('/account/restore', [RestoreAccountController::class, 'store'])
        ->middleware('throttle:auth-attempts')
        ->name('account.restore.store');
});
