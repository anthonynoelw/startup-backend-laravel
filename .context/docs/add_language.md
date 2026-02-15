# Language/Localization Feature

## Overview

**Status:** Implemented (API-only)

The application supports multi-language responses for API endpoints using Laravel's localization system with automatic locale negotiation based on the `Accept-Language` HTTP header.

**Important:** Language switching is currently **only implemented for the API**, not for web frontend views.

## What's Been Implemented

### 1. Language Negotiation Middleware

-   **Middleware:** `app/Http/Middleware/LanguageNegotiationMiddleware.php`
-   **Registered as:** `language.negotiate`
-   **Applied to:** All API v1 routes (`/api/v1/*`)

The middleware:

-   Reads the `Accept-Language` header from API requests
-   Parses quality values (e.g., `de-DE,de;q=0.9,en;q=0.8`)
-   Matches against available locales
-   Sets Laravel's app locale for the request
-   Falls back to default locale if no match

### 2. Translation File Structure (Laravel Industry Standard)

We use Laravel's recommended **hybrid approach**:

```
/lang
  /en/                    # PHP files for Laravel framework messages
    auth.php             # Authentication messages
    validation.php       # Validation error messages
    passwords.php        # Password reset messages
    pagination.php       # Pagination labels
  /de/                   # German framework translations
    auth.php
    validation.php
    passwords.php
    pagination.php
  en.json                # JSON for ALL custom site/API content (at root!)
  de.json                # German custom content (at root!)
```

**Why this structure?**

-   **PHP subdirectories** (`lang/en/`): Framework messages that Laravel uses internally (validation, auth, etc.)
-   **JSON files at root** (`lang/en.json`): All your custom API messages and content
-   **Recommended by Laravel** for applications with many translatable strings

### 3. Configuration

**`config/app.php`:**

```php
'locale' => env('APP_LOCALE', 'en'),
'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
'available_locales' => ['en', 'de'],
```

### 4. API Routes

**`routes/api.php`:**

```php
Route::prefix('v1')->middleware(['throttle:api', 'language.negotiate'])->group(function () {
    // All routes here use language negotiation
});
```

### 5. Usage in Code

API responses use the `__()` helper:

```php
// Using JSON translations (custom content)
return [
    'message' => __('Login successful'),
    'error' => __('The provided credentials are incorrect.'),
];

// Validation errors automatically use framework PHP files
$request->validate([
    'email' => 'required|email',  // Error messages auto-translated
]);
```

### 6. Tests

**10 comprehensive tests** in `tests/Feature/ApiLocaleNegotiationTest.php`:

-   German locale from header
-   English locale from header
-   Fallback for unsupported languages
-   Quality value parsing
-   Region-specific locales (e.g., `de-DE` → `de`)
-   Validation errors in negotiated language
-   Success messages in different languages

## How to Add a New Language

### Example: Adding Spanish (es)

#### Step 1: Update Available Locales

**File:** `config/app.php`

```php
'available_locales' => ['en', 'de', 'es'],  // Add 'es'
```

#### Step 2: Create Framework Translation Files

Copy English framework files and translate:

```bash
# Copy English framework translations
cp -r lang/en lang/es

# Then edit each file:
# - lang/es/auth.php
# - lang/es/validation.php
# - lang/es/passwords.php
# - lang/es/pagination.php
```

**Example:** `lang/es/auth.php`

```php
<?php

return [
    'failed' => 'Estas credenciales no coinciden con nuestros registros.',
    'password' => 'La contraseña proporcionada es incorrecta.',
    'throttle' => 'Demasiados intentos de inicio de sesión. Por favor, inténtelo de nuevo en :seconds segundos.',
];
```

#### Step 3: Create JSON Translation File

**File:** `lang/es.json` (at root of lang directory!)

```json
{
    "Welcome to our application!": "¡Bienvenido a nuestra aplicación!",
    "The provided credentials are incorrect.": "Las credenciales proporcionadas son incorrectas.",
    "Login successful": "Inicio de sesión exitoso",
    "Dashboard": "Panel de control",
    "Settings": "Configuración",
    "Profile": "Perfil",
    "Logout": "Cerrar sesión",
    "Login": "Iniciar sesión",
    "Email": "Correo electrónico",
    "Password": "Contraseña"
}
```

**Important:**

-   JSON files go **at the root** of the `lang/` directory, NOT inside subdirectories
-   Use the full English text as the key
-   Each language needs its own JSON file (e.g., `es.json`, `fr.json`)

#### Step 4: Test the New Language

```bash
# Test API with Spanish
curl -X POST https://your-app.test/api/v1/login \
  -H "Accept-Language: es" \
  -H "Content-Type: application/json" \
  -d '{"email": "invalid@example.com", "password": "wrong", "device_name": "test"}'

# Should return Spanish error messages
```

#### Step 5: Add Tests (Optional but Recommended)

Add test cases in `tests/Feature/ApiLocaleNegotiationTest.php`:

```php
public function test_api_uses_spanish_locale_from_accept_language_header(): void
{
    $response = $this->postJson('/api/v1/login', [
        'email' => 'invalid@example.com',
        'password' => 'wrongpassword',
        'device_name' => 'test-device',
    ], [
        'Accept-Language' => 'es',
    ]);

    $response->assertStatus(422);
    $errorMessage = $response->json('errors.email.0');
    $this->assertEquals('Las credenciales proporcionadas son incorrectas.', $errorMessage);
}
```

Run tests:

```bash
php artisan test --filter=ApiLocaleNegotiation
```

## How It Works

### Request Flow

```
1. Client sends API request with Accept-Language header
   ↓
2. Middleware (language.negotiate) intercepts the request
   ↓
3. Parse Accept-Language: "es-ES,es;q=0.9,en;q=0.8"
   ↓
4. Match against available_locales: ['en', 'de', 'es']
   ↓
5. Set app()->setLocale('es')
   ↓
6. All __() calls use Spanish translations
   ↓
7. Response returned in Spanish
```

### Priority Order

1. **Highest quality** preferred locale from `Accept-Language` header
2. **Fallback** to `config('app.fallback_locale')` (English)

### Examples

```bash
# Spanish with quality values
Accept-Language: es-ES,es;q=0.9,en;q=0.8
→ Returns Spanish (highest quality supported language)

# German
Accept-Language: de-DE,de;q=0.9
→ Returns German

# Unsupported language (French) falls back to English
Accept-Language: fr-FR,fr;q=0.9
→ Returns English (fallback)

# Multiple supported languages - uses highest quality
Accept-Language: de;q=0.7,en;q=0.9,es;q=0.5
→ Returns English (q=0.9 is highest)
```

## Important Notes

### API-Only Implementation

⚠️ **Language switching is currently ONLY for API endpoints.**

-   ✅ **API routes** (`/api/v1/*`): Full locale negotiation based on `Accept-Language` header
-   ❌ **Web routes** (`/`, `/test`, etc.): No locale negotiation, always use default language

### Web Frontend (Not Implemented)

If you need language switching for web views in the future:

1. Apply `language.negotiate` middleware to web routes
2. Implement session-based locale storage for user preference
3. Add language switcher UI components
4. Update Blade templates to use `{{ __('Text') }}`

### Translation Keys

-   **Framework messages** (validation, auth): Use short keys

    ```php
    __('validation.required')  // From lang/en/validation.php
    ```

-   **Custom content** (API messages): Use full English text as key
    ```php
    __('Login successful')  // From lang/en.json
    ```

### Laravel Pint

After adding new translations, run code formatter:

```bash
vendor/bin/pint
```

## Quick Reference

| Task                       | Command/File                                     |
| -------------------------- | ------------------------------------------------ |
| Add supported locale       | Edit `config/app.php` → `available_locales`      |
| Add framework translations | Create `lang/{locale}/` directory with PHP files |
| Add custom content         | Create `lang/{locale}.json` at root              |
| Test API locale            | `curl -H "Accept-Language: de" /api/v1/endpoint` |
| Run locale tests           | `php artisan test --filter=ApiLocaleNegotiation` |
| View all translations      | Check `lang/` directory                          |

## Resources

-   [Laravel Localization Docs](https://laravel.com/docs/12.x/localization)
-   [ISO 639-1 Language Codes](https://en.wikipedia.org/wiki/List_of_ISO_639-1_codes)
-   [Accept-Language Header Spec](https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Accept-Language)

## Current Supported Languages

-   **English (en)** - Default
-   **German (de)** - Fully translated

## Future Enhancements

Potential improvements:

-   [ ] Add more languages (es, fr, it, etc.)
-   [ ] Implement web frontend locale switching
-   [ ] Add database-driven translations
-   [ ] Support for RTL languages (ar, he)
-   [ ] Laravel Lang package integration for community translations
