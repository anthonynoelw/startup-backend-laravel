<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Schedule automatic pruning of soft-deleted models.
 *
 * Runs daily at 2:00 AM to permanently delete soft-deleted records
 * that are older than the configured retention period.
 */
Schedule::command('model:prune')
    ->daily()
    ->at('02:00')
    ->withoutOverlapping()
    ->onOneServer();

/**
 * Send warning emails to users N days before permanent deletion.
 *
 * Runs daily. N is configured via MODEL_PRUNE_WARNING_DAYS_BEFORE_DELETION (default 7).
 */
Schedule::command('users:send-deletion-warnings', [
    '--days' => config('app.prune.warning_days_before_deletion', 7),
])
    ->daily()
    ->at('09:00')
    ->withoutOverlapping()
    ->onOneServer();
