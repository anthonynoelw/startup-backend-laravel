<?php

namespace Tests\Feature\Authorization;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--force' => true]);

        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/admin-only', fn () => response('OK', 200));
    }

    public function test_admin_can_access_filament_panel(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $response = $this->actingAs($admin)->get('/founta-panel');

        $response->assertStatus(200);
    }

    public function test_editor_can_access_filament_panel(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $response = $this->actingAs($editor)->get('/founta-panel');

        $response->assertStatus(200);
    }

    public function test_user_cannot_access_filament_panel(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        $response = $this->actingAs($user)->get('/founta-panel');

        $response->assertStatus(403);
    }

    public function test_guest_redirected_to_login(): void
    {
        $response = $this->get('/founta-panel');

        $response->assertRedirect();
        $this->assertStringContainsString('login', $response->headers->get('Location'));
    }

    public function test_ensure_role_middleware_allows_admin_on_protected_route(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $response = $this->actingAs($admin)->get('/admin-only');

        $response->assertStatus(200);
    }

    public function test_ensure_role_middleware_denies_editor_on_protected_route(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $response = $this->actingAs($editor)->get('/admin-only');

        $response->assertStatus(403);
    }
}
