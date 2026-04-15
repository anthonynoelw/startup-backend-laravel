# ADR-003: Throttling Strategy for Sensitive Endpoints

## Decision

Apply dedicated limiters for API, web, auth attempts, and email verification flows.

## Context

Authentication and verification endpoints are high-risk surfaces for brute-force and abuse patterns. Generic global limits are not sufficient.

## Alternatives

- Single global limiter for all routes.
- IP-only limiting without user/email awareness.
- No per-flow limiter customization.

## Trade-offs

- **Benefits:** Better abuse resistance and more precise control over high-risk endpoints.
- **Costs:** Additional configuration complexity and monitoring responsibility.

## Implementation

- Limiters are defined in `app/Providers/AppServiceProvider.php`.
- Keys consider user, IP, and email context where appropriate.
- Sensitive auth and verification routes explicitly reference dedicated limiters.

## Impact

- Improves resilience against credential abuse.
- Preserves normal-user experience while protecting critical flows.
