<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_api_login_is_rate_limited_after_5_attempts(): void
    {
        User::factory()->create([
            'email' => 'rate@example.com',
            'password' => bcrypt('password123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'rate@example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ]);

            $response->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/login', [
            'email' => 'rate@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_api_login_rate_limit_is_per_email(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => bcrypt('pw')]);
        User::factory()->create(['email' => 'b@example.com', 'password' => bcrypt('pw')]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'a@example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ]);
        }

        // Different email should still be allowed
        $response = $this->postJson('/api/v1/login', [
            'email' => 'b@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(422);
    }

    public function test_web_restore_is_rate_limited_after_5_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'restore-rate@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('account.restore.store'), [
                'email' => 'restore-rate@example.com',
                'password' => 'wrong',
                '_token' => csrf_token(),
            ]);

            $response->assertRedirect();
        }

        $response = $this->post(route('account.restore.store'), [
            'email' => 'restore-rate@example.com',
            'password' => 'wrong',
            '_token' => csrf_token(),
        ]);

        $response->assertStatus(429);
    }

    public function test_successful_login_still_counts_toward_rate_limit(): void
    {
        User::factory()->create([
            'email' => 'success@example.com',
            'password' => bcrypt('password123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'success@example.com',
                'password' => 'password123',
                'device_name' => 'test',
            ])->assertOk();
        }

        $response = $this->postJson('/api/v1/login', [
            'email' => 'success@example.com',
            'password' => 'password123',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_rate_limit_resets_after_decay(): void
    {
        User::factory()->create([
            'email' => 'decay@example.com',
            'password' => bcrypt('pw'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'decay@example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ]);
        }

        $this->postJson('/api/v1/login', [
            'email' => 'decay@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ])->assertStatus(429);

        $this->travel(61)->seconds();

        $response = $this->postJson('/api/v1/login', [
            'email' => 'decay@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(422);
    }
}
