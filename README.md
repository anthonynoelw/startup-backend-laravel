# startup-backend-laravel

Production-oriented backend built with Laravel for authentication, account lifecycle, role-based access control, and reliable data handling.  
This project is designed to demonstrate backend engineering quality through scalable architecture, clean code principles, and high test confidence with TDD.

## Tech Stack

- Laravel 12
- PHP 8.3
- Redis (cache and queue-oriented workflows)
- Laravel Sanctum
- PHPUnit
- Laravel Pint

## Engineering Quality Focus

### Scalable Architecture

- Versioned API surface (`/api/v1`) to support backward-compatible evolution
- Layered authorization (middleware, policies, and gates) for defense in depth
- Rate-limiting strategies tailored for auth-sensitive and verification endpoints
- Queue and scheduling support for asynchronous account lifecycle operations

### Clean Code

- Clear separation of concerns across controllers, requests, middleware, and policies
- Explicit validation boundaries via Form Requests
- Consistent domain conventions with enums and focused service responsibilities
- Centralized project standards and decision records in `project-docs/`

### Test Strategy (TDD-Oriented)

- Feature-first test coverage for authentication, role access, localization, and account lifecycle
- Behavioral tests for security-critical flows (verification, throttling, token behavior)
- Fast feedback loop with targeted test execution and style checks

## Project Structure

- `app/Http/Controllers/Api/V1` - API entry points
- `app/Http/Requests` - validation and input contracts
- `app/Http/Middleware` - request pipeline policies and negotiation
- `app/Policies` - authorization rules
- `routes/api.php` - public and protected API routes
- `routes/web.php` - browser-based verification and recovery routes
- `tests/Feature` and `tests/Unit` - behavior and unit coverage

## Getting Started

### Prerequisites

- PHP 8.3+
- Composer
- Node.js + npm
- Database (SQLite by default for local setup)
- Redis (recommended for parity with production-like behavior)

### Installation

```bash
ddev start
ddev composer install
cp .env.example .env
ddev artisan key:generate
ddev artisan migrate
ddev npm install
```

### Run Development Environment

```bash
ddev npm run dev
ddev artisan queue:work
```

### Run Tests

```bash
ddev artisan test --compact
```

### Code Style

```bash
vendor/bin/pint --dirty
```

## API Snapshot

Base prefix: `/api/v1`

- `POST /register`
- `POST /login`
- `GET /auth/check`
- `POST /forgot-password`
- `POST /logout`
- `GET /user/account/status`

## Flutter Frontend

All API endpoints required by the frontend are provided by this backend service.

Related Flutter application:

- [startup-frontend-flutter](https://github.com/ReneZ367/startup-frontend-flutter)

## Documentation for Contributors

Project-level engineering context, standards, and prompts live in `project-docs/`.

- Architecture and design decisions: `project-docs/decisions/`
- Standards and guardrails: `project-docs/standards/`
- Implementation playbooks: `project-docs/playbooks/`
- Review prompts: `project-docs/prompts/`

## License

This project is licensed under the MIT License.
