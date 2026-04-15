# Feature Audit Prompt (LLM)

Use this checklist when auditing a complete feature implementation. Always use Laravel Boost MCP (`search-docs`, `list-routes`, `list-artisan-commands`, and related tools) to verify up-to-date Laravel practices before reporting findings.

## 1. Scope the Changes

1. Run `git status --short` to list modified and untracked files.
2. Run `git diff --stat` for a summary of line changes.
3. Run `git diff` (or `git diff -- <path>`) to inspect actual code changes.
4. Identify the feature boundary: controllers, routes, requests, views, tests, and translations.

## 2. Laravel Boost MCP Documentation Check

Before evaluating implementation quality, query docs for the correct approach:

- `search-docs`: Use multiple broad queries. Examples:
  - `queries: ["password reset", "form request validation", "rate limiting routes"]`
  - `packages: ["laravel/framework"]` when relevant
- `list-routes`: Verify route names, methods, and controllers (for example `name: "password.reset"`).
- `list-artisan-commands`: Confirm correct Artisan usage when commands are involved.

Compare implementation with returned documentation and flag deviations from recommended patterns.

## 3. Project Standards Compliance

Check against `project-docs/standards/new-feature-guidelines.md`:

| Requirement | How to Verify |
|-------------|---------------|
| DSGVO compliance | New user data is exportable and no unnecessary PII is exposed |
| Generic error messages | No user enumeration; responses stay generic |
| Translation handling | Strings in `lang/*.json` per `project-docs/decisions/add-language.md` |
| Throttle on new routes | `throttle:auth-attempts` or another suitable limiter |
| Decision record | New ADR file added in `project-docs/decisions/` |
| Email templates | `{{-- blade-formatter-disable --}}` at top of Blade email views |

## 4. Laravel Conventions

- Controllers: put logic in controllers, not route closures. Use Form Requests for validation.
- Validation: avoid inline `$request->validate()` for non-trivial rules.
- `validated()` vs `$request->only()` vs `safe()`: use the method that matches downstream requirements.
- Password rules: prefer `Password::defaults()` or stronger explicit rules.
- Routes: keep route files thin with controller references only.
- Tests: use PHPUnit and cover happy paths, failure paths, and edge cases.
- Pint: run `vendor/bin/pint --dirty` before finalizing.
- Laravel 12: middleware in `bootstrap/app.php`; model casts may use `casts()`.

## 5. Feature-Specific Checks

### API Endpoints

- Versioned under `api/v1` (or current project convention)
- `language.negotiate` applied where locale-aware responses are needed
- JSON responses use translated messages
- Appropriate auth middleware (`auth:sanctum`, role checks)

### Web Routes

- Controller-based, no business logic in route closures
- CSRF protection in web middleware group
- Redirects use named routes through `route()`

### Password Reset / Auth

- `password.reset` and `password.update` named routes exist when expected
- `guest` middleware is used intentionally
- `Password::reset()` receives required fields (`email`, `password`, `password_confirmation`, `token`)

## 6. Test Coverage Audit

- Sufficiency: each new route/action has at least one test
- Happy path: valid flow succeeds
- Failure paths: validation errors, invalid token, unknown email
- Edge cases: authenticated vs guest, locale negotiation, rate limiting
- Run: `php artisan test --compact tests/Feature/<relevant>Test.php`

If tests pass but production fails, verify that the failing path is actually covered.

## 7. Output Format

Use this report format:

```text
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
| Test coverage sufficient | ✅/❌ | |

### Issues (by severity)
- High: [description]
- Medium: [description]
- Low: [description]

### Recommendations
- [actionable items]

### Test Status
- [pass/fail summary]
```
