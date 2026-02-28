<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserUlidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_user_uses_ulid_as_primary_key(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(Str::isUlid($user->id));
        $this->assertSame(26, strlen($user->id));
    }

    public function test_ulid_is_globally_unique(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $this->assertNotEquals($user1->id, $user2->id);
        $this->assertTrue(Str::isUlid($user1->id));
        $this->assertTrue(Str::isUlid($user2->id));
    }

    public function test_ulid_is_sortable_by_creation_time(): void
    {
        $firstUser = User::factory()->create();
        sleep(1); // Ensure different timestamps
        $secondUser = User::factory()->create();

        $users = User::orderBy('id')->get();

        $this->assertTrue($users->first()->is($firstUser));
        $this->assertTrue($users->last()->is($secondUser));
    }

    public function test_ulid_timestamp_can_be_extracted(): void
    {
        $user = User::factory()->create();
        $ulid = \Symfony\Component\Uid\Ulid::fromString($user->id);

        $timestamp = $ulid->getDateTime()->getTimestamp();
        $datetime = $ulid->getDateTime();

        $this->assertIsInt($timestamp);
        $this->assertInstanceOf(\DateTimeInterface::class, $datetime);
        $this->assertEqualsWithDelta(now()->timestamp, $timestamp, 2);
    }

    public function test_user_can_be_created_with_all_relationships(): void
    {
        $user = User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@ulid.test',
        ]);

        $this->assertDatabaseHas(User::class, [
            'id' => $user->id,
            'name' => 'Admin User',
            'email' => 'admin@ulid.test',
            'role' => RoleEnum::Admin->value,
        ]);

        $this->assertTrue(Str::isUlid($user->id));
    }

    public function test_soft_deletes_work_with_ulids(): void
    {
        $user = User::factory()->create();
        $userId = $user->id;

        $user->delete();

        $this->assertSoftDeleted(User::class, ['id' => $userId]);
        $this->assertNotNull(User::withTrashed()->find($userId)->deleted_at);
    }

    public function test_user_can_be_restored_after_soft_delete(): void
    {
        $user = User::factory()->create();
        $userId = $user->id;

        $user->delete();
        $this->assertSoftDeleted(User::class, ['id' => $userId]);

        $user->restore();
        $this->assertDatabaseHas(User::class, [
            'id' => $userId,
            'deleted_at' => null,
        ]);
    }

    public function test_factory_role_states_work_with_ulids(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $user = User::factory()->user()->create();

        $this->assertTrue(Str::isUlid($admin->id));
        $this->assertTrue(Str::isUlid($editor->id));
        $this->assertTrue(Str::isUlid($user->id));

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($editor->isEditor());
        $this->assertFalse($user->isAdmin());
    }

    public function test_ulid_prevents_sequential_enumeration(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // ULIDs are not sequential, so appending characters won't find related records
        $this->assertNotEquals($user1->id.'1', $user2->id);
        $this->assertNull(User::find($user1->id.'1'));
    }
}
