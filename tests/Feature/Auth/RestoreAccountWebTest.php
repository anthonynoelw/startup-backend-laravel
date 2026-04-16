<?php

namespace Tests\Feature\Auth;

use App\Mail\AccountDeletedNotification;
use App\Mail\AccountDeletionWarningNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreAccountWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_restore_page_is_accessible(): void
    {
        $response = $this->get(route('account.restore'));

        $response->assertOk();
        $response->assertSee(__('Restore your account'), false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_restore_form_posts_to_named_route(): void
    {
        $response = $this->get(route('account.restore'));

        $response->assertOk();
        $response->assertSee('action="'.route('account.restore.store').'"', false);
    }

    public function test_restore_form_restores_deleted_account(): void
    {
        $user = User::factory()->create([
            'email' => 'restore@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        $response = $this->post(route('account.restore.store'), [
            'email' => 'restore@example.com',
            'password' => 'password123',
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect(route('account.restore'));
        $response->assertSessionHas('status', 'restored');
        $this->assertDatabaseHas('users', [
            'email' => 'restore@example.com',
            'deleted_at' => null,
        ]);
    }

    public function test_restore_shows_success_message_after_restore(): void
    {
        $user = User::factory()->create([
            'email' => 'restore@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        $this->post(route('account.restore.store'), [
            'email' => 'restore@example.com',
            'password' => 'password123',
            '_token' => csrf_token(),
        ]);

        $response = $this->get(route('account.restore'));
        $response->assertSee(__('Your account has been restored successfully. You can now log in.'), false);
    }

    public function test_restore_form_fails_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'email' => 'restore@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->deleted_at = now()->subDays(5);
        $user->saveQuietly();

        $response = $this->post(route('account.restore.store'), [
            'email' => 'restore@example.com',
            'password' => 'wrongpassword',
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertNotNull(User::onlyTrashed()->where('email', 'restore@example.com')->first());
    }

    public function test_restore_form_fails_for_non_deleted_account(): void
    {
        User::factory()->create([
            'email' => 'active@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post(route('account.restore.store'), [
            'email' => 'active@example.com',
            'password' => 'password123',
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_restore_form_fails_for_nonexistent_account(): void
    {
        $response = $this->post(route('account.restore.store'), [
            'email' => 'ghost@example.com',
            'password' => 'password123',
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_restore_form_requires_email_and_password(): void
    {
        $response = $this->post(route('account.restore.store'), [
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_api_restore_route_no_longer_exists(): void
    {
        $response = $this->postJson('/api/v1/user/account/restore', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertNotFound();
    }

    public function test_deletion_email_contains_web_restore_link(): void
    {
        $user = User::factory()->create();

        $mailable = new AccountDeletedNotification($user, now()->addDays(30)->toFormattedDateString());
        $rendered = $mailable->render();

        $restoreUrl = route('account.restore');
        $this->assertStringContainsString($restoreUrl, $rendered);
        $this->assertStringNotContainsString('/api/v1/user/account/restore', $rendered);
    }

    public function test_warning_email_contains_web_restore_link(): void
    {
        $user = User::factory()->create();

        $mailable = new AccountDeletionWarningNotification($user, 7);
        $rendered = $mailable->render();

        $restoreUrl = route('account.restore');
        $this->assertStringContainsString($restoreUrl, $rendered);
        $this->assertStringNotContainsString('/api/v1/user/account/restore', $rendered);
    }

    public function test_email_restore_link_is_reachable(): void
    {
        $user = User::factory()->create();

        $mailable = new AccountDeletedNotification($user, now()->addDays(30)->toFormattedDateString());
        $rendered = $mailable->render();

        $restoreUrl = route('account.restore');
        $this->assertStringContainsString($restoreUrl, $rendered);

        $response = $this->get($restoreUrl);
        $response->assertOk();
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }
}
