## Project Setup Blocks

### 1. Core & Environment

- DDEV setup
- Install Laravel
- Initialize git
- Redis

### 2. Laravel Boost & Docs

- Laravel Boost
- dedoc/scramble for API docs

### 3. Frontend Stack

**Frontend Stack (Admin Only)**

- Vite and Tailwind are configured
- Install dependencies: `ddev npm install && ddev npm install vite --save-dev`
- Start dev server: `ddev npm run dev`

> Note: Vite must be installed as a local dev dependency (not just globally) for Laravel to find it. If you see a 'Cannot find package vite' error, run `ddev npm install vite --save-dev` and try again.

### 4. Admin Panel

- Filament
- Soft-delete support in Users resource (TrashedFilter, Restore, Force Delete actions)
- UserPolicy for role-based authorization: Admins manage all users and roles; Editors manage non-Admin users only; prevents privilege escalation

### 5. User Management & Auth

- seeders for roles/permissions
- Sanctum (tokens use ULIDs via custom `PersonalAccessToken` model)
- throttle
- guards and middleware for API/admin separation
- added forgot password using Laravel built-in password broker (`Password::sendResetLink`)
    - reset password via email link to browser
- register API (`POST /api/v1/register`): creates user with `RoleEnum::User`, returns Sanctum token; uses `RegisterRequest` with `Password::defaults()`, `throttle:auth-attempts`; generic error when email exists (DSGVO-compliant)

#### Rate limiting

Configured in [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php):

- **api** — 120/min by user ID or IP. Used on API routes (`routes/api.php`).
- **web** — 120/min by user ID or IP. Used on web routes (`routes/web.php`).
- **filament** — 120/min by user ID or IP. Used by the Filament panel.
- **auth-attempts** — 5/min and 15/h per IP, 5/min and 15/h per email when present. Used for API login, register, and web account restore.
- **email-verification** — 3/min and 10/h per authenticated user ID, plus 3/min per IP when unauthenticated. Used on `POST /api/v1/email/verification-notification` (`verification.send`).
- Rate limiting improvements: API login validated via `LoginRequest` Form Request; email normalized (trim + lower) in limiter and controller; auth-attempts key prefixes defined as private constants in `AppServiceProvider`; tests for IP-only (no email) and case-insensitive email bucket.

#### Account Deletion

- Deletion through API (`DELETE /api/v1/user/account`; requires verified email — see email verification below)
- Users are soft deleted
- Users get pruned after configurable retention (`MODEL_PRUNE_SOFT_DELETED_AFTER_DAYS`, default 30)
- Confirmation email sent on deletion
- Warning email sent N days before pruning (`MODEL_PRUNE_WARNING_DAYS_BEFORE_DELETION`, default 7), through scheduling
- Emails contain restoration link to browser restore page (`/account/restore`)
- Restore via web page only (no API restore route)
- Queue worker required for emails (`php artisan queue:work`)

### 6. API Versioning & Internationalization

- Api Versioning
- Negotiate (through middleware) app locale (language) if specific language is in header
- Language files implemented

> **See:** [.context/docs/add_language.md](.context/docs/add_language.md) — i18n implementation and how to add a language

### 7. Model Architecture

- ULIDs on all models including `personal_access_tokens`
- SoftDeletes with Pruning
- Configure pruning

> **See:** [.context/docs/model_information.md](.context/docs/model_information.md) — ULID and soft-delete patterns for new models

### Event Listeners

- On password reset, all Sanctum tokens are revoked via `RevokeTokensOnPasswordReset` event listener (fires on `Illuminate\Auth\Events\PasswordReset`).
- Email verification implemented for custom auth flow:
    - `User` now implements `MustVerifyEmail`
    - registration dispatches `Registered` event to send verification mail
    - resend endpoint: `POST /api/v1/email/verification-notification` (`verification.send`) with `throttle:email-verification` (see **Rate limiting** → `email-verification`)
    - boot / client check: `GET /api/v1/user/account/email-verification` (`user.account.email-verification`) — returns JSON `{ "email_verified": true|false }`; uses `auth:sanctum` + `role` only (no `verified` middleware) so apps can read state before calling verified-only routes
    - verification link uses named route `verification.verify` with relative signed URLs (`signed:relative` on the web route, `VerifyEmail::createUrlUsing` in `AppServiceProvider`) for proxy-safe validation
    - web handler: [app/Http/Controllers/Web/Auth/EmailVerificationController.php](app/Http/Controllers/Web/Auth/EmailVerificationController.php) + [app/Http/Requests/Web/Auth/EmailVerificationRequest.php](app/Http/Requests/Web/Auth/EmailVerificationRequest.php) (resolves user from route `id` / hash for token-based clients; JSON vs Blade success/invalid UX)
    - browser success and invalid-link Blade pages: `resources/views/auth/verify-email-success.blade.php`, `verify-email-invalid.blade.php`
    - **`verified` middleware** (Laravel `EnsureEmailIsVerified`) applies to: `GET /api/v1/user`, `POST /api/v1/logout`, `DELETE /api/v1/user/account`, `GET /api/v1/user/account/status` — not to the email-verification boot route or resend route
    - API JSON errors for clients: [app/Enums/ApiErrorCodeEnum.php](app/Enums/ApiErrorCodeEnum.php) — machine-readable `code` on selected 403 responses via [bootstrap/app.php](bootstrap/app.php) (`HttpException` mapping for unverified email + role `Unauthorized`, `InvalidSignatureException` for bad/expired signed links); invalid verification link (hash/user mismatch) returns JSON with `INVALID_VERIFICATION_LINK` from `EmailVerificationRequest`
    - Filament: `email_verified_at` on user form is **read-only** ([app/Filament/Resources/Users/Schemas/UserForm.php](app/Filament/Resources/Users/Schemas/UserForm.php))
