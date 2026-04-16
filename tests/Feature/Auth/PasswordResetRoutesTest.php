<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_password_reset_form_route_is_available(): void
    {
        $response = $this->get('/reset-password/test-token?email=user@example.com');

        $response->assertOk();
        $response->assertSee('name="token"', false);
        $response->assertSee('value="test-token"', false);
    }

    public function test_authenticated_user_can_open_password_reset_form_route(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/reset-password/test-token?email=user@example.com');

        $response->assertOk();
        $response->assertSee('name="token"', false);
    }

    public function test_reset_password_requires_password_confirmation_without_server_error(): void
    {
        $response = $this->from('/reset-password/test-token?email=user@example.com')
            ->post('/reset-password', [
                'token' => 'test-token',
                'email' => 'user@example.com',
                'password' => 'password123',
            ]);

        $response->assertRedirect('/reset-password/test-token?email=user@example.com');
        $response->assertSessionHasErrors(['password', 'password_confirmation']);
    }

    public function test_valid_reset_password_submission_resets_password_and_redirects(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $user->createToken('existing-device');
        $this->assertCount(1, $user->tokens);

        $token = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $newPassword = 'NewPass123';

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check($newPassword, $user->password));
        $this->assertCount(0, $user->tokens, 'All Sanctum tokens should be revoked on password reset.');
    }

    public function test_invalid_token_shows_error_and_redirects_back(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $response = $this->from('/reset-password/wrong-token?email=user@example.com')
            ->post('/reset-password', [
                'token' => 'wrong-token',
                'email' => 'user@example.com',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ]);

        $response->assertRedirect('/reset-password/wrong-token?email=user@example.com');
        $response->assertSessionHasErrors(['email']);
        $this->assertEquals(__('passwords.token'), $response->getSession()->get('errors')->first('email'));

        $user->refresh();
        $this->assertFalse(Hash::check('NewPass123', $user->password));
    }

    public function test_wrong_email_for_valid_token_fails(): void
    {
        $user = User::factory()->create(['email' => 'correct@example.com']);
        $token = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $response = $this->from('/reset-password/'.$token.'?email=wrong@example.com')
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'wrong@example.com',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email']);

        $user->refresh();
        $this->assertFalse(Hash::check('NewPass123', $user->password));
    }
}
