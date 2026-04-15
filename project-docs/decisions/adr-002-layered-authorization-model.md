# ADR-002: Layered Authorization Model

## Decision

Use layered authorization by combining route middleware, policies, and role gates.

## Context

Authorization is enforced across API routes, business actions, and Filament admin capabilities. A single mechanism is not enough to protect all entry points consistently.

## Alternatives

- Middleware-only role checks.
- Policy-only checks triggered in controllers.
- Ad hoc authorization checks embedded directly in handlers.

## Trade-offs

- **Benefits:** Defense in depth, clearer security boundaries, reduced privilege escalation risk.
- **Costs:** More moving parts and stronger need for authorization-focused tests.

## Implementation

- Route-level checks use `RoleMiddleware`.
- Resource and action checks use `UserPolicy`.
- Gates provide central capability definitions in the auth provider.

## Impact

- Reduces authorization drift between routes and business logic.
- Makes role behavior more explicit and testable.
