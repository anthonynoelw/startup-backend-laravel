<?php

namespace Tests\Feature\Authorization;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_user_has_role_after_creation(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->assertTrue($user->hasRole(RoleEnum::Editor));
        $this->assertTrue($user->isEditor());
        $this->assertFalse($user->isAdmin());
    }

    public function test_user_role_can_be_updated(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        $user->role = RoleEnum::Admin;
        $user->save();

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_role_label_returns_display_name(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $user = User::factory()->create(['role' => RoleEnum::User]);

        $this->assertSame('Administrator', $admin->roleLabel());
        $this->assertSame('Editor', $editor->roleLabel());
        $this->assertSame('User', $user->roleLabel());
    }
}
