# ADR-005: Email Verification in Custom Auth Flow

## Decision

Implement explicit email verification behavior for both API clients and browser verification flows.

## Context

Clients must detect verification state before calling verified-only endpoints, and verification links must remain robust across deployment environments.

## Alternatives

- Browser-only verification handling.
- Implicit verification assumptions in clients.
- Minimal error semantics without machine-readable API codes.

## Trade-offs

- **Benefits:** Better API UX, clearer verification state handling, safer signed-link behavior.
- **Costs:** More endpoints and error-path handling complexity.

## Implementation

- Verification and resend flows are exposed for API and web use cases.
- Signed link handling supports secure validation.
- Verification-related API responses include machine-readable error codes where needed.

## Impact

- Improves client-side reliability for verification-aware workflows.
- Reduces ambiguity around unverified access behavior.
