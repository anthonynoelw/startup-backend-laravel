<?php

namespace Tests\Feature\Lifecycle;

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
        $oldDeletedUser = User::factory()->create();
        $oldDeletedUser->deleted_at = now()->subDays(31);
        $oldDeletedUser->saveQuietly();

        $recentDeletedUser = User::factory()->create();
        $recentDeletedUser->deleted_at = now()->subDays(29);
        $recentDeletedUser->saveQuietly();

        User::factory()->create();

        $prunableUsers = (new User)->prunable()->get();

        $this->assertCount(1, $prunableUsers);
        $this->assertTrue($prunableUsers->first()->is($oldDeletedUser));
    }

    public function test_model_prune_command_removes_old_soft_deleted_users(): void
    {
        $oldUser = User::factory()->create(['email' => 'old@test.com']);
        $oldUser->deleted_at = now()->subDays(31);
        $oldUser->saveQuietly();

        $recentUser = User::factory()->create(['email' => 'recent@test.com']);
        $recentUser->deleted_at = now()->subDays(29);
        $recentUser->saveQuietly();

        User::factory()->create(['email' => 'active@test.com']);

        $this->assertCount(3, User::withTrashed()->get());
        $this->assertCount(1, User::all());

        Artisan::call('model:prune', ['--model' => User::class]);

        $this->assertCount(2, User::withTrashed()->get());
        $this->assertNull(User::withTrashed()->where('email', 'old@test.com')->first());
        $this->assertNotNull(User::withTrashed()->where('email', 'recent@test.com')->first());
        $this->assertNotNull(User::where('email', 'active@test.com')->first());
    }

    public function test_pruning_respects_configured_days(): void
    {
        config(['app.prune.soft_deleted_after_days' => 7]);

        $user8Days = User::factory()->create(['email' => 'eight@test.com']);
        $user8Days->deleted_at = now()->subDays(8);
        $user8Days->saveQuietly();

        $user6Days = User::factory()->create(['email' => 'six@test.com']);
        $user6Days->deleted_at = now()->subDays(6);
        $user6Days->saveQuietly();

        $this->assertCount(2, User::withTrashed()->get());

        Artisan::call('model:prune', ['--model' => User::class]);

        $this->assertCount(1, User::withTrashed()->get());
        $this->assertNull(User::withTrashed()->where('email', 'eight@test.com')->first());
        $this->assertNotNull(User::withTrashed()->where('email', 'six@test.com')->first());
    }

    public function test_active_users_are_never_pruned(): void
    {
        $user1 = User::factory()->create(['email' => 'user1@test.com']);
        $user2 = User::factory()->create(['email' => 'user2@test.com']);

        $user1->update(['created_at' => now()->subDays(100)]);
        $user2->update(['created_at' => now()->subDays(200)]);

        $this->assertCount(2, User::all());

        Artisan::call('model:prune', ['--model' => User::class]);

        $this->assertCount(2, User::all());
    }

    public function test_pretend_option_does_not_delete_records(): void
    {
        $user = User::factory()->create(['email' => 'test@test.com']);
        $user->deleted_at = now()->subDays(31);
        $user->saveQuietly();

        Artisan::call('model:prune', [
            '--model' => User::class,
            '--pretend' => true,
        ]);

        $this->assertCount(1, User::withTrashed()->get());
    }

    public function test_pruning_works_with_multiple_users(): void
    {
        $users = User::factory()->count(10)->create();
        foreach ($users as $user) {
            $user->deleted_at = now()->subDays(31);
            $user->saveQuietly();
        }

        $recentUsers = User::factory()->count(5)->create();
        foreach ($recentUsers as $user) {
            $user->deleted_at = now()->subDays(10);
            $user->saveQuietly();
        }

        User::factory()->count(3)->create();

        Artisan::call('model:prune', ['--model' => User::class]);

        $this->assertCount(8, User::withTrashed()->get());
        $this->assertCount(3, User::all());
    }

    public function test_config_default_is_30_days(): void
    {
        $defaultDays = config('app.prune.soft_deleted_after_days');

        $this->assertSame(30, $defaultDays);
    }
}
