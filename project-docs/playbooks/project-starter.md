# Project Starter Playbook

This playbook captures a pragmatic setup sequence for bootstrapping a production-oriented Laravel backend in this repository style.

## Setup Blocks

### 1. Core & Environment

- DDEV setup: `ddev config`, `ddev start`
- Install Laravel: `composer create-project laravel/laravel .`
- Initialize git: `git init`, add Laravel `.gitignore`
- Redis: `ddev get drud/ddev-redis && ddev restart`, set `REDIS_HOST=redis` in `.env`

### 2. Laravel Boost & Docs

- Install Laravel Boost: `composer require laravel/boost --dev`, `php artisan boost:install`
- Install dedoc/scramble for API docs: `composer require dedoc/scramble --dev`

### 3. Frontend Stack

**Frontend Stack (Admin Only)**

- Ensure Vite and Tailwind are configured
- Install dependencies: `ddev npm install && ddev npm install vite --save-dev`
- Start dev server: `ddev npm run dev`

> Note: Vite must be installed as a local dev dependency (not just globally) for Laravel to find it. If you see a "Cannot find package vite" error, run `ddev npm install vite --save-dev` and try again.

### 4. Admin Panel (Filament)

- Install Filament: `composer require filament/filament`, `php artisan filament:install`

### 5. User Management & Auth

- Install spatie/laravel-permission: `composer require spatie/laravel-permission`
- Publish config: `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
- Permissions can be added later if no current use case exists
- Create and run seeders for roles/permissions
- Install Sanctum: `ddev php artisan install:api`
- Add 2FA and throttling as needed
- Configure guards and middleware for API/admin separation

**Authorization: Gates vs Middleware**

- **Why both:** Gates express authorization logic and are ideal for controller/policy/UI checks. Middleware enforces access at route level.
- **Implemented:** Gates in `app/Providers/AuthServiceProvider.php` (`is-admin`, `is-editor`, `is-user`), `RoleMiddleware` alias `role` for route groups, Filament panel access via `FilamentUser::canAccessPanel()`.

### 6. API Versioning & Internationalization

- Group API routes under `/v1` in `routes/api.php`
- Enable localization in `config/app.php`
- Create language files under `lang/`
- Implement locale negotiation middleware

> **See:** `project-docs/decisions/add-language.md` — i18n implementation and how to add a language

### 7. Model Architecture

- Use ULIDs for primary keys (`$table->ulid('id')->primary()` and `HasUlids`)
- Add soft deletes with pruning (`$table->softDeletes()` and `SoftDeletes, Prunable`)
- Configure pruning via `.env` (`MODEL_PRUNE_SOFT_DELETED_AFTER_DAYS`)
- Use `foreignUlid()` for foreign keys

> **See:**
> - `project-docs/decisions/model-information.md` — ULID and soft-delete patterns for new models

### 8. Feature Flags & Monitoring

- Install Pennant: `composer require laravel/pennant`
- Install Spatie Health: `composer require spatie/laravel-health`
- Install Sentry: `composer require sentry/sentry-laravel`
- Install Telescope (dev): `composer require laravel/telescope --dev`

### 9. Billing & Backup

- Install Cashier Paddle: `composer require laravel/cashier-paddle`
- Install Laravel Backup: `composer require spatie/laravel-backup`
- Install Octane: `composer require laravel/octane`
- Install Horizon: `composer require laravel/horizon`

### 10. Testing & Static Analysis

- Install Larastan: `composer require nunomaduro/larastan --dev`
- Install Pint: `composer require laravel/pint --dev`
- Add tests for locale, auth, API versioning, and role access
- Add CI/CD workflows

### 11. Compliance & Production

- Implement user data export/deletion endpoints
- Use observers for anonymization where needed
- Document audit processes
- Ensure backup/restore strategy meets GDPR requirements
- Sync `.env` and locale files across environments
- Set up zero-downtime deploy and Redis for production

### 12. Final Production Steps

- Push to staging
- Set `TELESCOPE_ENABLED=false` in production
- Verify Redis and deployment behavior
- Run Horizon for queue scaling if required
- Verify `/admin` and API localization
