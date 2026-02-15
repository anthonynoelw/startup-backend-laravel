## Project Setup Blocks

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

> Note: Vite must be installed as a local dev dependency (not just globally) for Laravel to find it. If you see a 'Cannot find package vite' error, run `ddev npm install vite --save-dev` and try again.

### 4. Admin Panel (Filament)

- Install Filament: `composer require filament/filament`, `php artisan filament:install`

### 5. User Management & Auth

- Install spatie/laravel-permission: `composer require spatie/laravel-permission`
- Publish config: `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
- SKIPPED PERMISSIONS SINCE WE CAN ADD LATER AND I DONT HAVE A USE CASE RIGHT NOW
- Create and run seeders for roles/permissions
- Install Sanctum: `ddev php artisan install:api`, DONE
- Add 2FA and throttle as needed
- Configure guards and middleware for API/admin separation

**Authorization: Gates vs Middleware**

- **Why both:** Gates express authorization logic ("can this user do X?") and are ideal for checks inside controllers, policies, or UI actions. Middleware enforces access at the routing level (blocks before the controller runs) and is convenient for protecting whole route groups or panel routes.
- **Implemented:** Gates in `app/Providers/AuthServiceProvider.php` (is-admin, is-editor, is-user) for fine‑grained checks. `RoleMiddleware` (alias `role`) protects route groups (e.g. `role:admin,editor`). Filament panel access is controlled via `FilamentUser::canAccessPanel()` on the User model (Admin and Editor allowed). API routes (e.g. GET `/api/v1/user`) use `auth:sanctum` and `role:admin,editor,user`. Use middleware for coarse route-level protection and Gates for per-action or policy checks.

### 6. API Versioning & Internationalization

- Group API routes under `/v1` in `routes/api.php` DONE
- Enable localization: set `locale`, `fallback_locale`, `faker_locale` in `config/app.php`
- Create `/lang/en`, `/lang/de` etc. with message files
- Implement locale negotiation middleware

### 7. Model Architecture

    - Use ULIDs: `$table->ulid('id')` in migrations
    - Add SoftDeletes: `$table->softDeletes()`
    - Use enums for roles/statuses (Admin, Editor, User). Store a random string as the value for each role in the database, and use a label for frontend display (e.g. show "Admin" in views, but store a random string in the DB). This helps obscure role names for added security. Implement this pattern for all roles and update seeders/factories accordingly.
    - Add UserScope trait for multi-tenancy/auth filtering

### 8. Feature Flags & Monitoring

- Install pennant: `composer require laravel/pennant`
- Install spatie/laravel-health: `composer require spatie/laravel-health`
- Install sentry: `composer require sentry/sentry-laravel`
- Install Telescope (dev): `composer require laravel/telescope --dev`

### 9. Billing & Backup

- Install laravel/cashier-paddle: `composer require laravel/cashier-paddle`
- Install spatie/laravel-backup: `composer require spatie/laravel-backup`
- Install octane: `composer require laravel/octane`
- Install horizon: `composer require laravel/horizon`

### 10. Testing & Static Analysis

- Install Pest: `composer require pestphp/pest --dev`, `./vendor/bin/pest --init`
- Install Larastan: `composer require nunomaduro/larastan --dev`
- Install Pint: `composer require laravel/pint --dev`
- Add tests for locale, auth, API versioning, user roles, etc.
- Add to GitHub Actions CI/CD

### 11. Compliance & Production

- Implement endpoints for user data export/deletion
- Use model observers for anonymization
- Document audit processes (GDPR.md)
- Ensure backup/restore meets GDPR Art. 32
- Sync `.env` and locale files across all environments
- Set up zero-downtime deploy and Redis in production

### 12. Final Production Steps

- Push to Laravel Cloud staging
- Set `TELESCOPE_ENABLED=false` in production
- Enable Redis addon, verify zero-downtime deploy
- Run `php artisan horizon` for auto-scaling
- Verify `/admin` dashboard and API localization

4. **Panel Provider Architecture**: Follow Laravel 12 conventions for registering providers and middleware

- Register custom providers in `bootstrap/app.php` or as per Laravel 12 docs

5. **Frontend Build**: Set up Vite, Tailwind, and Breeze from the start

- `php artisan breeze:install api` (or blade, as needed)
- `npm install && npm run dev`
- Ensure Tailwind and Vite configs are correct

6. **User Management**: Install and configure spatie/laravel-permission, create seeders for roles/permissions

- `composer require spatie/laravel-permission`
- `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
- Create and run seeders for roles/permissions

7. **API Versioning & i18n**: Group API routes under `/v1` and enable localization

- In `routes/api.php`, use `Route::prefix('v1')->group(...)`
- Set up language files in `/lang/en`, `/lang/de`, etc.
- Implement locale negotiation middleware

8. **Model Architecture**: Use SoftDeletes, ULIDs, and enums for all models

- In migrations: `$table->ulid('id')`, `$table->softDeletes()`, enums as needed

9. **Feature Flags & Monitoring**: Install pennant, health, and sentry early

- `composer require laravel/pennant`
- `composer require spatie/laravel-health`
- `composer require sentry/sentry-laravel`
- Configure each package per docs

10. **Static Analysis**: Install and configure Larastan and Pint

- `composer require nunomaduro/larastan --dev`
- `composer require laravel/pint --dev`
- Add to CI/CD pipeline

11. **CI/CD & Environment**: Ensure .env and locale settings are identical in all environments

- Sync `.env` and locale files between local, staging, and production
