# Language/Localization Feature

## Overview

**Status:** Implemented (API-only)

The application supports multi-language responses for API endpoints using Laravel's localization system with automatic locale negotiation based on the `Accept-Language` HTTP header.

**Important:** Language switching is currently **only implemented for the API**, not for web frontend views.

## What's Been Implemented

### 1. Language Negotiation Middleware

- **Middleware:** `app/Http/Middleware/LanguageNegotiationMiddleware.php`
- **Registered as:** `language.negotiate`
- **Applied to:** All API v1 routes (`/api/v1/*`)

The middleware:

- Reads the `Accept-Language` header from API requests
- Parses quality values (for example `de-DE,de;q=0.9,en;q=0.8`)
- Matches against available locales
- Sets Laravel's app locale for the request
- Falls back to default locale if no match

### 2. Translation File Structure (Laravel Hybrid Approach)

```text
/lang
  /en/
    auth.php
    validation.php
    passwords.php
    pagination.php
  /de/
    auth.php
    validation.php
    passwords.php
    pagination.php
  en.json
  de.json
```

### 3. Configuration

`config/app.php`:

```php
'locale' => env('APP_LOCALE', 'en'),
'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
'available_locales' => ['en', 'de'],
```

### 4. API Routes

`routes/api.php`:

```php
Route::prefix('v1')->middleware(['throttle:api', 'language.negotiate'])->group(function () {
    // All routes here use language negotiation
});
```

### 5. Usage in Code

API responses use the `__()` helper:

```php
return [
    'message' => __('Login successful'),
    'error' => __('The provided credentials are incorrect.'),
];
```

### 6. Tests

Tests in `tests/Feature/ApiLocaleNegotiationTest.php` cover:

- locale from header
- fallback behavior
- quality values
- region-specific locales
- localized validation and success messages

## How to Add a New Language

### Example: Add Spanish (`es`)

1. Update `config/app.php`:

```php
'available_locales' => ['en', 'de', 'es'],
```

2. Create framework translation files:

```bash
cp -r lang/en lang/es
```

3. Create `lang/es.json` with custom content translations.
4. Verify with API requests using `Accept-Language: es`.
5. Add or update tests in `tests/Feature/ApiLocaleNegotiationTest.php`.

## Important Notes

- Locale negotiation is currently API-only.
- Web locale switching is not implemented.
- Framework translations use `lang/{locale}/*.php`.
- Custom translations use `lang/{locale}.json`.

## Resources

- [Laravel Localization Docs](https://laravel.com/docs/12.x/localization)
- [ISO 639-1 Language Codes](https://en.wikipedia.org/wiki/List_of_ISO_639-1_codes)
- [Accept-Language Header](https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Accept-Language)
