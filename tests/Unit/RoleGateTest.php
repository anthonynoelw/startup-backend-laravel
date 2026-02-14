<?php

namespace Tests\Unit;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_admin_passes_is_admin_gate(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->assertTrue($admin->can('is-admin'));
    }

    public function test_editor_does_not_pass_is_admin_gate(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->assertFalse($editor->can('is-admin'));
    }

    public function test_admin_passes_is_editor_gate(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->assertTrue($admin->can('is-editor'));
    }

    public function test_editor_passes_is_editor_gate(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->assertTrue($editor->can('is-editor'));
    }

    public function test_user_does_not_pass_is_editor_gate(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        $this->assertFalse($user->can('is-editor'));
    }

    public function test_authenticated_user_passes_is_user_gate(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::User]);

        $this->assertTrue($user->can('is-user'));
    }
}
