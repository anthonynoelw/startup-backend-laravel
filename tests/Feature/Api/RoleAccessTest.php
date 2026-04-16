<?php

namespace Tests\Feature\Api;

use App\Enums\ApiErrorCodeEnum;
use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);

        Route::prefix('api/v1')
            ->middleware(['throttle:api', 'language.negotiate', 'auth:sanctum', 'role:'.implode(',', RoleEnum::values())])
            ->group(function (): void {
                Route::get('/test/role-protected', fn (Request $request) => $request->user());
                Route::get('/test/admin-only', fn () => response()->json(['restricted' => true]))
                    ->middleware('role:admin');
            });
    }

    public function test_unauthenticated_cannot_access_protected_api(): void
    {
        $response = $this->getJson('/api/v1/test/role-protected');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_with_role_can_access_protected_api(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/test/role-protected');

        $response->assertStatus(200)
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);
    }

    public function test_authenticated_editor_can_access_protected_api(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        Sanctum::actingAs($editor);

        $response = $this->getJson('/api/v1/test/role-protected');

        $response->assertStatus(200)
            ->assertJsonPath('id', $editor->id);
    }

    public function test_authenticated_admin_can_access_protected_api(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/test/role-protected');

        $response->assertStatus(200)
            ->assertJsonPath('id', $admin->id);
    }

    public function test_user_role_receives_forbidden_json_with_code_when_route_requires_admin(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/test/admin-only');

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::UNAUTHORIZED->value)
            ->assertJsonPath('message', __('Unauthorized'));
    }

    public function test_editor_receives_forbidden_json_with_code_when_route_requires_admin(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        Sanctum::actingAs($editor);

        $response = $this->getJson('/api/v1/test/admin-only');

        $response->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::UNAUTHORIZED->value);
    }

    public function test_admin_can_access_admin_only_test_route(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/test/admin-only');

        $response->assertOk()
            ->assertJsonPath('restricted', true);
    }
}
