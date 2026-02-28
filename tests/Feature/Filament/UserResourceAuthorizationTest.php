<?php

namespace Tests\Feature\Filament;

use App\Enums\RoleEnum;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_user_list(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertSuccessful();
    }

    public function test_editor_can_view_user_list(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->actingAs($editor);

        Livewire::test(ListUsers::class)
            ->assertSuccessful();
    }

    public function test_admin_can_see_role_field_when_creating_user(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->assertFormFieldExists('role');
    }

    public function test_editor_cannot_see_role_field_when_creating_user(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->actingAs($editor);

        Livewire::test(CreateUser::class)
            ->assertFormFieldIsHidden('role');
    }

    public function test_admin_can_edit_other_users_roles(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);
        $targetUser = User::factory()->create(['role' => RoleEnum::User]);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $targetUser->id])
            ->assertFormFieldExists('role')
            ->fillForm([
                'name' => $targetUser->name,
                'email' => $targetUser->email,
                'role' => RoleEnum::Editor->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, [
            'id' => $targetUser->id,
            'role' => RoleEnum::Editor->value,
        ]);
    }

    public function test_admin_cannot_see_role_field_when_editing_own_account(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->id])
            ->assertFormFieldIsHidden('role');
    }

    public function test_editor_cannot_see_role_field_when_editing_any_user(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $targetUser = User::factory()->create(['role' => RoleEnum::User]);

        $this->actingAs($editor);

        Livewire::test(EditUser::class, ['record' => $targetUser->id])
            ->assertFormFieldIsHidden('role');
    }

    public function test_editor_can_edit_non_admin_users(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $targetUser = User::factory()->create(['role' => RoleEnum::User, 'name' => 'Original Name']);

        $this->actingAs($editor);

        Livewire::test(EditUser::class, ['record' => $targetUser->id])
            ->fillForm([
                'name' => 'Updated Name',
                'email' => $targetUser->email,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, [
            'id' => $targetUser->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_editor_cannot_edit_admin_users(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $adminUser = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($editor);

        Livewire::test(EditUser::class, ['record' => $adminUser->id])
            ->assertForbidden();
    }

    public function test_editor_cannot_delete_admin_users(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $adminUser = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($editor);

        $this->assertFalse($editor->can('delete', $adminUser));
    }

    public function test_editor_can_delete_non_admin_users(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $targetUser = User::factory()->create(['role' => RoleEnum::User]);

        $this->actingAs($editor);

        $this->assertTrue($editor->can('delete', $targetUser));
    }

    public function test_admin_can_delete_any_user(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);
        $targetUser = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);

        $this->assertTrue($admin->can('delete', $targetUser));
    }

    public function test_editor_can_force_delete_non_admin_users(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);
        $regularUser = User::factory()->create(['role' => RoleEnum::User]);
        $adminUser = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($editor);
        $this->assertTrue($editor->can('forceDelete', $regularUser));
        $this->assertFalse($editor->can('forceDelete', $adminUser));
    }

    public function test_admin_can_force_delete_any_user(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);
        $targetUser = User::factory()->create(['role' => RoleEnum::User]);
        $anotherAdmin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);
        $this->assertTrue($admin->can('forceDelete', $targetUser));
        $this->assertTrue($admin->can('forceDelete', $anotherAdmin));
    }

    public function test_admin_can_create_users(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);

        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'role' => RoleEnum::Editor->value,
                'password' => 'password123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, [
            'email' => 'newuser@example.com',
            'role' => RoleEnum::Editor->value,
        ]);
    }

    public function test_editor_can_create_users_with_default_role(): void
    {
        $editor = User::factory()->create(['role' => RoleEnum::Editor]);

        $this->actingAs($editor);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, [
            'email' => 'newuser@example.com',
            'role' => RoleEnum::User->value,
        ]);
    }
}
