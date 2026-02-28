<?php

namespace App\Console\Commands;

use App\Mail\AccountDeletionWarningNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDeletionWarningEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:send-deletion-warnings {--days= : Days before permanent deletion to send warning (default: from config)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send warning emails to users whose accounts will be permanently deleted soon';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $warningDays = (int) ($this->option('days') ?: config('app.prune.warning_days_before_deletion', 7));
        $retentionDays = config('app.prune.soft_deleted_after_days', 30);
        // Users pruned in $warningDays days were deleted (retention - warning) days ago.
        // We only notify users whose deleted_at falls on that single calendar day (exactly N days before prune).
        $daysAgoDeleted = $retentionDays - $warningDays;
        $warningDate = now()->subDays($daysAgoDeleted);

        $this->info("Sending warnings to users deleted around {$warningDate->toDateString()}...");

        $users = User::onlyTrashed()
            ->whereBetween('deleted_at', [
                $warningDate->copy()->startOfDay(),
                $warningDate->copy()->endOfDay(),
            ])
            ->get();

        if ($users->isEmpty()) {
            $this->info('No users found matching the criteria.');

            return self::SUCCESS;
        }

        $this->info("Found {$users->count()} user(s) to notify.");

        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        $sent = 0;
        foreach ($users as $user) {
            try {
                Mail::to($user->email)->send(
                    new AccountDeletionWarningNotification($user, $warningDays)
                );

                $sent++;
            } catch (\Exception $e) {
                $this->error("\nFailed to send email to {$user->email}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $this->info("Successfully sent {$sent} warning email(s).");

        return self::SUCCESS;
    }
}
