<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class UserPruningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_prunable_query_returns_old_soft_deleted_users(): void
    {
        // Create user and soft delete it 31 days ago
        $oldDeletedUser = User::factory()->create();
        $oldDeletedUser->deleted_at = now()->subDays(31);
        $oldDeletedUser->saveQuietly();

        // Create user and soft delete it 29 days ago (should NOT be pruned)
        $recentDeletedUser = User::factory()->create();
        $recentDeletedUser->deleted_at = now()->subDays(29);
        $recentDeletedUser->saveQuietly();

        // Create active user (should NOT be pruned)
        $activeUser = User::factory()->create();

        // Get prunable users
        $prunableUsers = (new User)->prunable()->get();

        $this->assertCount(1, $prunableUsers);
        $this->assertTrue($prunableUsers->first()->is($oldDeletedUser));
    }

    public function test_model_prune_command_removes_old_soft_deleted_users(): void
    {
        // Create user deleted 31 days ago
        $oldUser = User::factory()->create(['email' => 'old@test.com']);
        $oldUser->deleted_at = now()->subDays(31);
        $oldUser->saveQuietly();

        // Create user deleted 29 days ago
        $recentUser = User::factory()->create(['email' => 'recent@test.com']);
        $recentUser->deleted_at = now()->subDays(29);
        $recentUser->saveQuietly();

        // Create active user
        $activeUser = User::factory()->create(['email' => 'active@test.com']);

        // Before pruning
        $this->assertCount(3, User::withTrashed()->get());
        $this->assertCount(1, User::all()); // Only active user

        // Run pruning
        Artisan::call('model:prune', ['--model' => User::class]);

        // After pruning - old user should be permanently deleted
        $this->assertCount(2, User::withTrashed()->get());
        $this->assertNull(User::withTrashed()->where('email', 'old@test.com')->first());
        $this->assertNotNull(User::withTrashed()->where('email', 'recent@test.com')->first());
        $this->assertNotNull(User::where('email', 'active@test.com')->first());
    }

    public function test_pruning_respects_configured_days(): void
    {
        // Temporarily set config to 7 days
        config(['app.prune.soft_deleted_after_days' => 7]);

        // Create user deleted 8 days ago (should be pruned with 7-day config)
        $user8Days = User::factory()->create(['email' => 'eight@test.com']);
        $user8Days->deleted_at = now()->subDays(8);
        $user8Days->saveQuietly();

        // Create user deleted 6 days ago (should NOT be pruned)
        $user6Days = User::factory()->create(['email' => 'six@test.com']);
        $user6Days->deleted_at = now()->subDays(6);
        $user6Days->saveQuietly();

        $this->assertCount(2, User::withTrashed()->get());

        // Run pruning
        Artisan::call('model:prune', ['--model' => User::class]);

        // Only 8-day-old user should be pruned
        $this->assertCount(1, User::withTrashed()->get());
        $this->assertNull(User::withTrashed()->where('email', 'eight@test.com')->first());
        $this->assertNotNull(User::withTrashed()->where('email', 'six@test.com')->first());
    }

    public function test_active_users_are_never_pruned(): void
    {
        // Create active users
        $user1 = User::factory()->create(['email' => 'user1@test.com']);
        $user2 = User::factory()->create(['email' => 'user2@test.com']);

        // Manually set created_at to 100 days ago (but NOT soft-deleted)
        $user1->update(['created_at' => now()->subDays(100)]);
        $user2->update(['created_at' => now()->subDays(200)]);

        $this->assertCount(2, User::all());

        // Run pruning
        Artisan::call('model:prune', ['--model' => User::class]);

        // All active users should remain
        $this->assertCount(2, User::all());
        $this->assertNotNull(User::where('email', 'user1@test.com')->first());
        $this->assertNotNull(User::where('email', 'user2@test.com')->first());
    }

    public function test_pretend_option_does_not_delete_records(): void
    {
        // Create old soft-deleted user
        $user = User::factory()->create(['email' => 'test@test.com']);
        $user->deleted_at = now()->subDays(31);
        $user->saveQuietly();

        $this->assertCount(1, User::withTrashed()->get());

        // Run with --pretend flag
        Artisan::call('model:prune', [
            '--model' => User::class,
            '--pretend' => true,
        ]);

        // User should still exist (not deleted in pretend mode)
        $this->assertCount(1, User::withTrashed()->get());
        $this->assertNotNull(User::withTrashed()->where('email', 'test@test.com')->first());
    }

    public function test_pruning_works_with_multiple_users(): void
    {
        // Create 10 users all deleted 31 days ago
        $users = User::factory()->count(10)->create();
        foreach ($users as $user) {
            $user->deleted_at = now()->subDays(31);
            $user->saveQuietly();
        }

        // Create 5 recent soft-deleted users
        $recentUsers = User::factory()->count(5)->create();
        foreach ($recentUsers as $user) {
            $user->deleted_at = now()->subDays(10);
            $user->saveQuietly();
        }

        // Create 3 active users
        User::factory()->count(3)->create();

        $this->assertCount(18, User::withTrashed()->get());
        $this->assertCount(3, User::all());

        // Run pruning
        Artisan::call('model:prune', ['--model' => User::class]);

        // Should have 8 users left (5 recent deleted + 3 active)
        $this->assertCount(8, User::withTrashed()->get());
        $this->assertCount(3, User::all());
    }

    public function test_config_default_is_30_days(): void
    {
        // Don't set config, use default
        $defaultDays = config('app.prune.soft_deleted_after_days');

        $this->assertSame(30, $defaultDays);
    }
}
