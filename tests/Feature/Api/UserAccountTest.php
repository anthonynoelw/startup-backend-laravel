<?php

namespace Tests\Feature\Api;

use App\Mail\AccountDeletedNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        Mail::fake();
    }

    public function test_authenticated_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/user/account');

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'restore_deadline',
                'retention_days',
                'deleted_at',
            ]);

        $this->assertSoftDeleted(User::class, ['id' => $user->id]);
    }

    public function test_deleting_account_sends_confirmation_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/user/account');

        Mail::assertQueued(AccountDeletedNotification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    public function test_deleting_account_revokes_all_tokens(): void
    {
        $user = User::factory()->create();
        $token1 = $user->createToken('device1')->plainTextToken;
        $token2 = $user->createToken('device2')->plainTextToken;

        $this->assertCount(2, $user->tokens);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/user/account');

        // Refresh user to get updated token count
        $user = User::withTrashed()->find($user->id);
        $this->assertCount(0, $user->tokens()->whereNull('deleted_at')->get());
    }

    public function test_unauthenticated_user_cannot_delete_account(): void
    {
        $response = $this->deleteJson('/api/v1/user/account');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_check_account_status(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/user/account/status');

        $response->assertOk()
            ->assertJson([
                'status' => 'active',
                'message' => 'Your account is active.',
            ]);
    }

    public function test_deleted_user_can_check_account_deletion_status(): void
    {
        $user = User::factory()->create();
        $user->deleted_at = now()->subDays(10);
        $user->saveQuietly();

        $response = $this->actingAs($user->withTrashed()->find($user->id), 'sanctum')
            ->getJson('/api/v1/user/account/status');

        $response->assertOk()
            ->assertJson([
                'status' => 'deleted',
            ])
            ->assertJsonStructure([
                'message',
                'deleted_at',
                'permanent_deletion_date',
                'days_remaining',
                'can_restore',
            ]);
    }

    public function test_unauthenticated_user_cannot_check_status(): void
    {
        $response = $this->getJson('/api/v1/user/account/status');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_check_email_verification_status_when_verified(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/user/account/email-verification');

        $response->assertOk()
            ->assertJson([
                'email_verified' => true,
            ]);

        $this->assertIsString($response->json('email_verified_at'));
        $this->assertSame(
            $user->fresh()->email_verified_at?->toIso8601String(),
            $response->json('email_verified_at')
        );
    }

    public function test_authenticated_user_can_check_email_verification_status_when_unverified(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/user/account/email-verification');

        $response->assertOk()
            ->assertJson([
                'email_verified' => false,
                'email_verified_at' => null,
            ]);
    }

    public function test_unauthenticated_user_cannot_check_email_verification_status(): void
    {
        $response = $this->getJson('/api/v1/user/account/email-verification');

        $response->assertUnauthorized();
    }

    public function test_email_verification_status_accepts_bearer_token(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $response = $this->getJson('/api/v1/user/account/email-verification', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJson([
                'email_verified' => false,
                'email_verified_at' => null,
            ]);
    }

    public function test_deletion_returns_correct_retention_period(): void
    {
        config(['app.prune.soft_deleted_after_days' => 45]);

        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/user/account');

        $response->assertOk()
            ->assertJson([
                'retention_days' => 45,
            ]);
    }

    public function test_status_shows_can_restore_false_after_retention_period(): void
    {
        $user = User::factory()->create();
        $user->deleted_at = now()->subDays(31); // Beyond 30-day retention
        $user->saveQuietly();

        $response = $this->actingAs($user->withTrashed()->find($user->id), 'sanctum')
            ->getJson('/api/v1/user/account/status');

        $response->assertOk()
            ->assertJson([
                'status' => 'deleted',
                'can_restore' => false,
            ]);
    }
}
