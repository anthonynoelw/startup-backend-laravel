<?php

namespace Tests\Unit;

use App\Listeners\RevokeTokensOnPasswordReset;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevokeTokensOnPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_listener_revokes_all_tokens_when_password_reset_event_fires(): void
    {
        $user = User::factory()->create();
        $user->createToken('device-1');
        $user->createToken('device-2');
        $this->assertCount(2, $user->tokens);

        $listener = new RevokeTokensOnPasswordReset;
        $listener->handle(new PasswordReset($user));

        $user->refresh();
        $this->assertCount(0, $user->tokens);
    }
}
