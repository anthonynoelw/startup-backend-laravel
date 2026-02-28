<?php

use App\Http\Controllers\RestoreAccountController;
use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => 'hello')->name('login');

Route::middleware('throttle:web')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    // Restore account (browser page for email link; no auth required)
    Route::get('/account/restore', [RestoreAccountController::class, 'show'])->name('account.restore');
    Route::post('/account/restore', [RestoreAccountController::class, 'store'])
        ->middleware('throttle:login')
        ->name('account.restore.store');

    // used in tests
    Route::middleware(['auth', 'role:admin'])->get('/admin-only', fn () => response('OK', 200));
});
