<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiLocaleNegotiationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_uses_german_locale_from_accept_language_header(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'de',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('Die angegebenen Anmeldedaten sind falsch.', $errorMessage);
    }

    public function test_api_uses_english_locale_from_accept_language_header(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'en',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);

        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('The provided credentials are incorrect.', $errorMessage);
    }

    public function test_api_falls_back_to_default_locale_for_unsupported_language(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'fr',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);

        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('The provided credentials are incorrect.', $errorMessage);
    }

    public function test_api_respects_quality_values_in_accept_language(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'fr;q=0.5,de;q=0.9,en;q=0.7',
        ]);

        $response->assertStatus(422);
        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('Die angegebenen Anmeldedaten sind falsch.', $errorMessage);
    }

    public function test_api_handles_region_specific_locales(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'de-DE',
        ]);

        $response->assertStatus(422);
        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('Die angegebenen Anmeldedaten sind falsch.', $errorMessage);
    }

    public function test_api_uses_default_locale_when_no_accept_language_header(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(422);
        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('The provided credentials are incorrect.', $errorMessage);
    }

    public function test_validation_errors_appear_in_negotiated_language(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'not-an-email',
            'password' => '',
            'device_name' => '',
        ], [
            'Accept-Language' => 'de',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'password', 'device_name']);

        $errors = $response->json('errors');
        $this->assertStringContainsString('E-Mail', $errors['email'][0]);
        $this->assertStringContainsString('erforderlich', $errors['password'][0]);
        $this->assertStringContainsString('erforderlich', $errors['device_name'][0]);
    }

    public function test_successful_login_message_in_german(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'de',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token', 'message']);
        $this->assertEquals('Anmeldung erfolgreich', $response->json('message'));
    }

    public function test_successful_login_message_in_english(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'en',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token', 'message']);
        $this->assertEquals('Login successful', $response->json('message'));
    }

    public function test_forgot_password_message_in_german(): void
    {
        $response = $this->postJson('/api/v1/forgot-password', [
            'email' => 'unknown@example.com',
        ], [
            'Accept-Language' => 'de',
        ]);

        $response->assertOk();
        $this->assertEquals(
            'Wenn Ihre E-Mail-Adresse in unserem System existiert, wurde ein Link zum Zurücksetzen des Passworts gesendet.',
            $response->json('message')
        );
    }

    public function test_complex_accept_language_header_parsing(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'invalid@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'test-device',
        ], [
            'Accept-Language' => 'fr-FR,fr;q=0.9,de-DE;q=0.8,de;q=0.7,en-US;q=0.6,en;q=0.5',
        ]);

        $response->assertStatus(422);
        $errorMessage = $response->json('errors.email.0');
        $this->assertEquals('Die angegebenen Anmeldedaten sind falsch.', $errorMessage);
    }
}
