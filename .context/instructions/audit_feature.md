# Feature Audit Instructions (LLM)

Use this checklist when auditing a complete feature implementation. **Always use Laravel Boost MCP** (`search-docs`, `list-routes`, `list-artisan-commands`, etc.) to verify state-of-the-art Laravel practices before reporting findings.

## 1. Scope the Changes

1. Run `git status --short` to list modified and untracked files.
2. Run `git diff --stat` for a summary of line changes.
3. Run `git diff` (or `git diff -- <path>`) to inspect actual code changes.
4. Identify the feature boundary: controllers, routes, requests, views, tests, translations.

## 2. Laravel Boost MCP – Documentation Check

Before judging any implementation, query the docs for the correct approach:

- **`search-docs`** – Use multiple broad queries. Examples:
  - `queries: ["password reset", "form request validation", "rate limiting routes"]`
  - `packages: ["laravel/framework"]` when you know the package
- **`list-routes`** – Verify route names, methods, and controllers (e.g. `name: "password.reset"`).
- **`list-artisan-commands`** – Confirm correct Artisan usage if the feature uses commands.

Compare the implementation against the returned documentation. Flag any deviation from Laravel’s recommended patterns.

## 3. Project Guidelines Compliance

Check against [.context/requirements/guidelines_new_feature.md](.context/requirements/guidelines_new_feature.md):

| Requirement | How to Verify |
|-------------|---------------|
| DSGVO compliance | New user data exportable? No unnecessary PII exposure? |
| Generic error messages | No user enumeration; messages like `__('If your email exists...')` |
| Translation handling | Strings in `lang/*.json` per [.context/docs/add_language.md](.context/docs/add_language.md) |
| Throttle on new routes | `throttle:auth-attempts` or appropriate limiter on sensitive endpoints |
| Implemented note | Entry added to [.context/docs/implemented.md](.context/docs/implemented.md) |
| Email templates | `{{-- blade-formatter-disable --}}` at top of Blade email views |

## 4. Laravel Conventions (from laravel-boost.mdc)

- **Controllers** – Logic in controllers, not route closures. Use Form Requests for validation.
- **Validation** – Form Request classes; no inline `$request->validate()` for non-trivial rules.
- **`validated()` vs `$request->only()` vs `safe()`** – `validated()` returns only keys with rules; `password_confirmation` is not returned by `confirmed`. Use `$request->only()` when passing raw fields to `Password::reset()` etc. Use `$request->safe()->only([...])` when you need a validated subset.
- **Password rules** – Prefer `Password::defaults()` or `Password::min(8)` over plain `min:8`; consider `mixedCase()->uncompromised()` in production.
- **Routes** – Thin route files; controller references only.
- **Tests** – PHPUnit (use `php artisan make:test --phpunit {name}` to create). Convert Pest tests to PHPUnit. Cover happy path, failure path, and edge cases. Use `assertValid`, `assertInvalid`, `assertOnlyInvalid` for validation assertions.
- **Pint** – Run `vendor/bin/pint --dirty` before finalizing.
- **Laravel 12** – Middleware in `bootstrap/app.php`; `casts()` method on models; no `app\Console\Kernel.php`.

## 5. Feature-Specific Checks

### API Endpoints

- Versioned under `api/v1` (or current convention).
- `language.negotiate` middleware for locale-aware responses.
- JSON responses with translated messages.
- Appropriate auth middleware (`auth:sanctum`, role checks).

### Web / Browser Routes

- Controller-based; no business logic in route closures.
- CSRF protection (web middleware group).
- Redirect targets use `route()` with named routes.

### Password Reset / Auth

- `password.reset` and `password.update` named routes if using built-in notifications.
- `guest` middleware only if you intentionally block logged-in users (can cause redirects).
- `Password::reset()` receives `email`, `password`, `password_confirmation`, `token` from request.

## 6. Test Coverage Audit

- **Sufficiency** – Verify enough tests exist: each new route/controller action has at least one test; flag if the feature adds logic without corresponding tests.
- **Happy path** – Full valid flow succeeds (e.g. reset password with all fields).
- **Failure paths** – Validation errors, wrong token, unknown email.
- **Edge cases** – Authenticated vs guest, locale negotiation, rate limiting.
- Run: `php artisan test --compact tests/Feature/<relevant>Test.php`

If tests pass but production fails, check whether the failing path is actually covered.

## 7. Output Format

Provide a structured audit report:

```
## Audit Report: [Feature Name]

### Scope
- Files changed: [list]
- Lines: +X / -Y

### Laravel Boost MCP Findings
- search-docs: [relevant doc references]
- list-routes: [route verification]

### Compliance
| Guideline | Status | Notes |
|-----------|--------|-------|
| DSGVO | ✅/❌ | |
| Generic errors | ✅/❌ | |
| Translations | ✅/❌ | |
| Throttle | ✅/❌ | |
| Implemented note | ✅/❌ | |
| Test coverage sufficient | ✅/❌ | Each route/action tested; happy/failure/edge covered |

### Issues (by severity)
- **High**: [description]
- **Medium**: [description]
- **Low**: [description]

### Recommendations
- [actionable items]

### Test Status
- [pass/fail summary]
```
