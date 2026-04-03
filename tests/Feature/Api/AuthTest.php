<?php

namespace Tests\Feature\Api;

use App\Enums\ApiErrorCodeEnum;
use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_auth_check_returns_401_without_token(): void
    {
        $response = $this->getJson('/api/v1/auth/check');

        $response->assertStatus(401);
    }

    public function test_auth_check_returns_200_with_valid_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/auth/check', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('valid', true);
    }

    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(401);
    }

    public function test_forgot_password_sends_reset_notification_for_existing_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'forgot@example.com']);

        $response = $this->postJson('/api/v1/forgot-password', [
            'email' => 'forgot@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('If your email exists in our system, a password reset link has been sent.'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_returns_same_message_for_unknown_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/forgot-password', [
            'email' => 'missing@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('If your email exists in our system, a password reset link has been sent.'));

        Notification::assertNothingSent();
    }

    public function test_forgot_password_requires_a_valid_email_address(): void
    {
        $response = $this->postJson('/api/v1/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_unverified_authenticated_user_can_resend_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->postJson('/api/v1/email/verification-notification', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('If your account requires verification, a new verification email has been sent.'));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_user_resend_verification_returns_generic_message_without_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->postJson('/api/v1/email/verification-notification', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('If your account requires verification, a new verification email has been sent.'));

        Notification::assertNothingSent();
    }

    public function test_resend_verification_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $request = fn () => $this
            ->withServerVariables(['REMOTE_ADDR' => '10.30.40.50'])
            ->postJson('/api/v1/email/verification-notification', [], [
                'Authorization' => 'Bearer '.$token,
            ]);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $request()->assertOk();
        }

        $request()->assertStatus(429);
    }

    public function test_user_can_verify_email_with_valid_signed_link(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
            absolute: false
        );

        $response = $this->getJson($verificationUrl);

        $response->assertOk()
            ->assertJsonPath('message', __('If your account requires verification, your email has been verified.'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_user_sees_success_screen_when_opening_verification_link_in_browser(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
            absolute: false
        );

        $response = $this->get($verificationUrl);

        $response->assertOk()
            ->assertSee(__('Email verification completed'))
            ->assertSee(__('Your email has been verified. You can now return to the app.'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_user_sees_invalid_screen_for_mismatched_signed_verification_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1('not-the-user-email'),
            ],
            absolute: false
        );

        $response = $this->get($verificationUrl);

        $response->assertStatus(200)
            ->assertSee(__('Verification link unavailable'))
            ->assertSee(__('The verification link is invalid or has expired.'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_json_request_gets_403_for_mismatched_signed_verification_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1('not-the-user-email'),
            ],
            absolute: false
        );

        $response = $this->getJson($verificationUrl);

        $response->assertStatus(403)
            ->assertJsonPath('message', __('The verification link is invalid or has expired.'))
            ->assertJsonPath('code', ApiErrorCodeEnum::INVALID_VERIFICATION_LINK->value);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_json_request_gets_403_with_invalid_signature_code_for_expired_verification_link(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
            absolute: false
        );

        $response = $this->getJson($verificationUrl);

        $response->assertStatus(403)
            ->assertJsonPath('message', __('The verification link is invalid or has expired.'))
            ->assertJsonPath('code', ApiErrorCodeEnum::INVALID_SIGNATURE->value);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_json_request_gets_invalid_link_code_when_verification_user_id_not_found(): void
    {
        $unknownId = (string) Str::ulid();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $unknownId,
                'hash' => sha1('any@example.com'),
            ],
            absolute: false
        );

        $response = $this->getJson($verificationUrl);

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::INVALID_VERIFICATION_LINK->value);
    }

    public function test_user_sees_invalid_screen_for_expired_verification_link(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
            absolute: false
        );

        $response = $this->get($verificationUrl);

        $response->assertStatus(403)
            ->assertSee(__('Verification link unavailable'))
            ->assertSee(__('The verification link is invalid or has expired.'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_user_cannot_access_verified_account_routes(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/user/account/status', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::EMAIL_NOT_VERIFIED->value)
            ->assertJsonPath('message', __('Your email address is not verified.'));
    }

    public function test_unverified_user_gets_german_message_when_accept_language_is_de(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/user/account/status', [
            'Authorization' => 'Bearer '.$token,
            'Accept-Language' => 'de,en;q=0.8',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::EMAIL_NOT_VERIFIED->value)
            ->assertJsonPath('message', 'Ihre E-Mail-Adresse ist nicht verifiziert.');
    }

    public function test_unverified_user_cannot_access_get_user_route(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/user', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::EMAIL_NOT_VERIFIED->value);
    }

    public function test_unverified_user_cannot_logout_via_api(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->postJson('/api/v1/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::EMAIL_NOT_VERIFIED->value);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_verified_user_can_access_verified_account_routes(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/user/account/status', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk();
    }

    public function test_verified_user_can_fetch_current_user_via_api(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->getJson('/api/v1/user', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);
    }

    public function test_authenticated_user_can_logout_and_token_is_revoked(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->postJson('/api/v1/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('Logged out successfully'));

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_creates_user_and_returns_token(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'register@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['token', 'message'])
            ->assertJsonPath('message', __('Registration successful'));

        $this->assertDatabaseHas('users', [
            'email' => 'register@example.com',
            'name' => 'Test User',
        ]);

        $user = User::where('email', 'register@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(RoleEnum::User, $user->role);
        Notification::assertSentTo($user, VerifyEmail::class);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        $checkResponse = $this->getJson('/api/v1/auth/check', [
            'Authorization' => 'Bearer '.$token,
        ]);
        $checkResponse->assertOk()->assertJsonPath('valid', true);
    }

    public function test_register_returns_generic_error_when_email_already_exists(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['registration'])
            ->assertJsonPath('errors.registration.0', __('Registration failed. Please try again.'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_register_returns_generic_error_when_email_exists_only_on_soft_deleted_user(): void
    {
        $user = User::factory()->create(['email' => 'soft-deleted@example.com']);
        $user->delete();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'soft-deleted@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['registration'])
            ->assertJsonPath('errors.registration.0', __('Registration failed. Please try again.'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_register_requires_valid_email(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_requires_password_confirmation(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'register@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_requires_minimum_password_length(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'register@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_requires_all_fields(): void
    {
        $response = $this->postJson('/api/v1/register', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'device_name']);
    }

    public function test_register_normalizes_email_before_persisting(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Email Normalize',
            'email' => '  Test+Register@Example.COM  ',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'email' => 'test+register@example.com',
        ]);
    }

    public function test_login_normalizes_email_before_authentication(): void
    {
        $user = User::factory()->create([
            'email' => 'normalize-login@example.com',
            'password' => 'Password123!',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => '  NORMALIZE-LOGIN@EXAMPLE.COM  ',
            'password' => 'Password123!',
            'device_name' => 'test-device',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('Login successful'));

        $this->assertEquals('normalize-login@example.com', $user->fresh()->email);
    }

    public function test_forgot_password_normalizes_email_before_lookup(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'forgot-normalize@example.com']);

        $response = $this->postJson('/api/v1/forgot-password', [
            'email' => '  FORGOT-NORMALIZE@EXAMPLE.COM  ',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('If your email exists in our system, a password reset link has been sent.'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_register_is_rate_limited_after_repeated_attempts(): void
    {
        $request = fn () => $this
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->postJson('/api/v1/register', [
                'email' => 'throttle-register@example.com',
            ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $request()->assertStatus(422);
        }

        $request()->assertStatus(429);
    }
}
