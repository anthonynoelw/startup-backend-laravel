<?php

namespace Tests\Feature;

use App\Mail\AccountDeletionWarningNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendDeletionWarningEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        Mail::fake();
    }

    public function test_command_sends_warning_only_to_users_deleted_exactly_warning_days_before_prune(): void
    {
        config(['app.prune.soft_deleted_after_days' => 30]);
        config(['app.prune.warning_days_before_deletion' => 7]);

        // Exactly 7 days before prune = deleted (30 - 7) = 23 days ago → gets email
        $userSevenDaysBefore = User::factory()->create(['email' => 'seven@example.com']);
        $userSevenDaysBefore->deleted_at = now()->subDays(23)->startOfDay();
        $userSevenDaysBefore->saveQuietly();

        Artisan::call('users:send-deletion-warnings');

        Mail::assertQueued(AccountDeletionWarningNotification::class, function ($mail) use ($userSevenDaysBefore) {
            return $mail->hasTo($userSevenDaysBefore->email) && $mail->daysRemaining === 7;
        });
    }

    public function test_command_does_not_send_to_user_deleted_6_days_before_prune(): void
    {
        config(['app.prune.soft_deleted_after_days' => 30]);
        config(['app.prune.warning_days_before_deletion' => 7]);

        // 6 days before prune = deleted 24 days ago → not in the "7 days before" window → no email
        $userSixDaysBefore = User::factory()->create(['email' => 'six@example.com']);
        $userSixDaysBefore->deleted_at = now()->subDays(24)->startOfDay();
        $userSixDaysBefore->saveQuietly();

        Artisan::call('users:send-deletion-warnings');

        Mail::assertNotQueued(AccountDeletionWarningNotification::class, function ($mail) use ($userSixDaysBefore) {
            return $mail->hasTo($userSixDaysBefore->email);
        });
    }

    public function test_command_does_not_send_to_user_deleted_8_days_before_prune(): void
    {
        config(['app.prune.soft_deleted_after_days' => 30]);
        config(['app.prune.warning_days_before_deletion' => 7]);

        // 8 days before prune = deleted 22 days ago → not in the "7 days before" window → no email
        $userEightDaysBefore = User::factory()->create(['email' => 'eight@example.com']);
        $userEightDaysBefore->deleted_at = now()->subDays(22)->startOfDay();
        $userEightDaysBefore->saveQuietly();

        Artisan::call('users:send-deletion-warnings');

        Mail::assertNotQueued(AccountDeletionWarningNotification::class, function ($mail) use ($userEightDaysBefore) {
            return $mail->hasTo($userEightDaysBefore->email);
        });
    }

    public function test_command_succeeds_when_no_users_in_window(): void
    {
        $exitCode = Artisan::call('users:send-deletion-warnings');

        $this->assertSame(0, $exitCode);
        Mail::assertNothingQueued();
    }

    public function test_command_respects_days_option_override(): void
    {
        config(['app.prune.soft_deleted_after_days' => 30]);

        // With --days=3: only users deleted (30 - 3) = 27 days ago get the email
        $user = User::factory()->create(['email' => 'three@example.com']);
        $user->deleted_at = now()->subDays(27)->startOfDay();
        $user->saveQuietly();

        Artisan::call('users:send-deletion-warnings', ['--days' => 3]);

        Mail::assertQueued(AccountDeletionWarningNotification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email) && $mail->daysRemaining === 3;
        });
    }
}
