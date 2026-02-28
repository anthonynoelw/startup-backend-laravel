## Project Setup Blocks

### 1. Core & Environment

-   DDEV setup: `ddev config`, `ddev start`
-   Install Laravel: `composer create-project laravel/laravel .`
-   Initialize git: `git init`, add Laravel `.gitignore`
-   Redis: `ddev get drud/ddev-redis && ddev restart`, set `REDIS_HOST=redis` in `.env`

### 2. Laravel Boost & Docs

-   Install Laravel Boost: `composer require laravel/boost --dev`, `php artisan boost:install`
-   Install dedoc/scramble for API docs: `composer require dedoc/scramble --dev`

### 3. Frontend Stack

**Frontend Stack (Admin Only)**

-   Ensure Vite and Tailwind are configured
-   Install dependencies: `ddev npm install && ddev npm install vite --save-dev`
-   Start dev server: `ddev npm run dev`

> Note: Vite must be installed as a local dev dependency (not just globally) for Laravel to find it. If you see a 'Cannot find package vite' error, run `ddev npm install vite --save-dev` and try again.

### 4. Admin Panel (Filament)

-   Install Filament: `composer require filament/filament`, `php artisan filament:install`

### 5. User Management & Auth

-   Install spatie/laravel-permission: `composer require spatie/laravel-permission`
-   Publish config: `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
-   SKIPPED PERMISSIONS SINCE WE CAN ADD LATER AND I DONT HAVE A USE CASE RIGHT NOW
-   Create and run seeders for roles/permissions
-   Install Sanctum: `ddev php artisan install:api`, DONE
-   Add 2FA and throttle as needed
-   Configure guards and middleware for API/admin separation

**Authorization: Gates vs Middleware**

-   **Why both:** Gates express authorization logic ("can this user do X?") and are ideal for checks inside controllers, policies, or UI actions. Middleware enforces access at the routing level (blocks before the controller runs) and is convenient for protecting whole route groups or panel routes.
-   **Implemented:** Gates in `app/Providers/AuthServiceProvider.php` (is-admin, is-editor, is-user) for fine‑grained checks. `RoleMiddleware` (alias `role`) protects route groups (e.g. `role:admin,editor`). Filament panel access is controlled via `FilamentUser::canAccessPanel()` on the User model (Admin and Editor allowed). API routes (e.g. GET `/api/v1/user`) use `auth:sanctum` and `role:admin,editor,user`. Use middleware for coarse route-level protection and Gates for per-action or policy checks.

### 6. API Versioning & Internationalization

-   Group API routes under `/v1` in `routes/api.php` DONE
-   Enable localization: set `locale`, `fallback_locale`, `faker_locale` in `config/app.php`
-   Create `/lang/en`, `/lang/de` etc. with message files
-   Implement locale negotiation middleware

> **See:** [.context/docs/add_language.md](.context/docs/add_language.md) — i18n implementation and how to add a language

### 7. Model Architecture

-   **Use ULIDs for Primary Keys**: `$table->ulid('id')->primary()` in migrations, `use HasUlids;` in models
-   **Add SoftDeletes with Pruning**: `$table->softDeletes()` in migrations, `use SoftDeletes, Prunable;` in models
-   **Configure pruning**: Set `MODEL_PRUNE_SOFT_DELETED_AFTER_DAYS` in `.env` (default: 30 days)
-   **Add UserScope trait** for multi-tenancy/auth filtering when needed
-   **Foreign keys**: Use `$table->foreignUlid('user_id')->constrained()` instead of `unsignedBigInteger()`

> **See:**
> - [.context/docs/model_information.md](.context/docs/model_information.md) — ULID and soft-delete patterns for new models
> - [.context/docs/account_lifecycle.md](.context/docs/account_lifecycle.md) — Account lifecycle (soft deletes, pruning, API, emails, scheduling)

### 8. Feature Flags & Monitoring

-   Install pennant: `composer require laravel/pennant`
-   Install spatie/laravel-health: `composer require spatie/laravel-health`
-   Install sentry: `composer require sentry/sentry-laravel`
-   Install Telescope (dev): `composer require laravel/telescope --dev`

### 9. Billing & Backup

-   Install laravel/cashier-paddle: `composer require laravel/cashier-paddle`
-   Install spatie/laravel-backup: `composer require spatie/laravel-backup`
-   Install octane: `composer require laravel/octane`
-   Install horizon: `composer require laravel/horizon`

### 10. Testing & Static Analysis

-   Install Pest: `composer require pestphp/pest --dev`, `./vendor/bin/pest --init`
-   Install Larastan: `composer require nunomaduro/larastan --dev`
-   Install Pint: `composer require laravel/pint --dev`
-   Add tests for locale, auth, API versioning, user roles, etc.
-   Add to GitHub Actions CI/CD

### 11. Compliance & Production

-   Implement endpoints for user data export/deletion
-   Use model observers for anonymization
-   Document audit processes (GDPR.md)
-   Ensure backup/restore meets GDPR Art. 32
-   Sync `.env` and locale files across all environments
-   Set up zero-downtime deploy and Redis in production

### 12. Final Production Steps

-   Push to Laravel Cloud staging
-   Set `TELESCOPE_ENABLED=false` in production
-   Enable Redis addon, verify zero-downtime deploy
-   Run `php artisan horizon` for auto-scaling
-   Verify `/admin` dashboard and API localization

---

## Documentation

| File | Purpose |
|------|---------|
| [add_language.md](.context/docs/add_language.md) | i18n implementation and how to add a language |
| [future_implementation.md](.context/docs/future_implementation.md) | Logging and monitoring roadmap (not yet implemented) |
| [projekt_starter.md](.context/docs/projekt_starter.md) | This checklist |
| [account_lifecycle.md](.context/docs/account_lifecycle.md) | Account lifecycle (soft deletes, pruning, API, emails, scheduling) |
| [model_information.md](.context/docs/model_information.md) | ULID and soft-delete patterns for new models |
