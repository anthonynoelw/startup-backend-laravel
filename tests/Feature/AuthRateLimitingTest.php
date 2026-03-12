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

    public function test_api_login_rate_limit_is_per_email_and_ip(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => bcrypt('pw')]);
        User::factory()->create(['email' => 'b@example.com', 'password' => bcrypt('pw')]);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'a@example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ])->assertStatus(422);
        }

        // Different email should still work (hasn't hit email+IP combo limit)
        $response = $this->postJson('/api/v1/login', [
            'email' => 'b@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(422);

        // But 6th request from same IP should be blocked by IP-only limit
        $response = $this->postJson('/api/v1/login', [
            'email' => 'c@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_api_login_without_email_is_rate_limited_by_ip_after_5_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => '',
                'password' => 'wrong',
                'device_name' => 'test',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/login', [
            'email' => '',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_api_login_rate_limit_treats_same_email_case_insensitively(): void
    {
        User::factory()->create([
            'email' => 'case@example.com',
            'password' => bcrypt('password123'),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'User@Example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ])->assertStatus(422);
        }

        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'user@example.com',
                'password' => 'wrong',
                'device_name' => 'test',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/login', [
            'email' => 'user@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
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

    public function test_auth_attempts_hourly_limit_blocks_16th_attempt_for_same_email(): void
    {
        User::factory()->create(['email' => 'hourly@example.com', 'password' => bcrypt('pw')]);

        // 15 attempts over 3 minute windows (to avoid 5/min IP limit)
        for ($window = 0; $window < 3; $window++) {
            for ($i = 0; $i < 5; $i++) {
                $this->postJson('/api/v1/login', [
                    'email' => 'hourly@example.com',
                    'password' => 'wrong',
                    'device_name' => 'test',
                ])->assertStatus(422);
            }
            if ($window < 2) {
                $this->travel(61)->seconds();
            }
        }

        // 16th attempt within the hour should be blocked by hourly limit
        $response = $this->postJson('/api/v1/login', [
            'email' => 'hourly@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_auth_attempts_hourly_limit_blocks_16th_attempt_from_same_ip(): void
    {
        foreach (range(1, 15) as $n) {
            User::factory()->create([
                'email' => "iphour{$n}@example.com",
                'password' => bcrypt('pw'),
            ]);
        }

        // 15 attempts from same IP over 3 minute windows (different emails to avoid email hourly limit)
        for ($window = 0; $window < 3; $window++) {
            for ($i = 1; $i <= 5; $i++) {
                $n = $window * 5 + $i;
                $this->postJson('/api/v1/login', [
                    'email' => "iphour{$n}@example.com",
                    'password' => 'wrong',
                    'device_name' => 'test',
                ])->assertStatus(422);
            }
            if ($window < 2) {
                $this->travel(61)->seconds();
            }
        }

        // 16th attempt from same IP within the hour should be blocked by IP hourly limit
        User::factory()->create(['email' => 'iphour16@example.com', 'password' => bcrypt('pw')]);
        $response = $this->postJson('/api/v1/login', [
            'email' => 'iphour16@example.com',
            'password' => 'wrong',
            'device_name' => 'test',
        ]);

        $response->assertStatus(429);
    }

    public function test_web_restore_hourly_limit_blocks_16th_attempt_for_same_email(): void
    {
        $user = User::factory()->create(['email' => 'restore-hourly@example.com', 'password' => bcrypt('pw')]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        for ($window = 0; $window < 3; $window++) {
            for ($i = 0; $i < 5; $i++) {
                $this->post(route('account.restore.store'), [
                    'email' => 'restore-hourly@example.com',
                    'password' => 'wrong',
                    '_token' => csrf_token(),
                ])->assertRedirect();
            }
            if ($window < 2) {
                $this->travel(61)->seconds();
            }
        }

        $response = $this->post(route('account.restore.store'), [
            'email' => 'restore-hourly@example.com',
            'password' => 'wrong',
            '_token' => csrf_token(),
        ]);

        $response->assertStatus(429);
    }

    public function test_web_restore_hourly_limit_blocks_16th_attempt_from_same_ip(): void
    {
        foreach (range(1, 15) as $n) {
            $user = User::factory()->create([
                'email' => "restore-ip-hour{$n}@example.com",
                'password' => bcrypt('pw'),
            ]);
            $user->deleted_at = now()->subDays(5);
            $user->saveQuietly();
        }

        for ($window = 0; $window < 3; $window++) {
            for ($i = 1; $i <= 5; $i++) {
                $n = $window * 5 + $i;
                $this->post(route('account.restore.store'), [
                    'email' => "restore-ip-hour{$n}@example.com",
                    'password' => 'wrong',
                    '_token' => csrf_token(),
                ])->assertRedirect();
            }
            if ($window < 2) {
                $this->travel(61)->seconds();
            }
        }

        $user = User::factory()->create(['email' => 'restore-ip-hour16@example.com', 'password' => bcrypt('pw')]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        $response = $this->post(route('account.restore.store'), [
            'email' => 'restore-ip-hour16@example.com',
            'password' => 'wrong',
            '_token' => csrf_token(),
        ]);

        $response->assertStatus(429);
    }
}
