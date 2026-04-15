# ADR-001: API-First Auth and Account Lifecycle

## Decision

Implement authentication and account lifecycle through versioned API endpoints (`/api/v1`) with Laravel Sanctum.

## Context

The system needs secure token-based authentication, stable API contracts for clients, and clear separation of public versus protected actions.

## Alternatives

- Session-first web authentication with limited API coverage.
- JWT-based authentication with custom token handling.
- Mixed auth patterns per endpoint without versioned API boundaries.

## Trade-offs

- **Benefits:** Predictable API behavior, native Laravel integration, strong request validation boundaries.
- **Costs:** Additional API maintenance discipline and explicit endpoint lifecycle management.

## Implementation

- Auth and account flows are exposed under `/api/v1`.
- Validation is handled through dedicated Form Requests.
- Sensitive endpoints include throttle protections.

## Impact

- Improves client integration stability.
- Reduces auth logic drift by centralizing behavior in versioned routes.
