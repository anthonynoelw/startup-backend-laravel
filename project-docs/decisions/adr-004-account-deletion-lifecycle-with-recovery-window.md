# ADR-004: Account Deletion Lifecycle with Recovery Window

## Decision

Implement account deletion with soft deletes, restoration support, and scheduled pruning.

## Context

Users need recoverability after deletion requests while the system must still enforce retention and eventual cleanup policies.

## Alternatives

- Immediate hard deletion without recovery.
- Soft deletion without scheduled pruning.
- Manual recovery and cleanup outside application workflows.

## Trade-offs

- **Benefits:** Safer lifecycle handling, better user recoverability, cleaner compliance posture.
- **Costs:** More lifecycle states and dependency on background scheduling/queues.

## Implementation

- Account deletion uses soft deletes.
- Warning and confirmation emails support lifecycle transparency.
- Pruning runs after the configured retention window.

## Impact

- Reduces accidental data loss from immediate deletion.
- Improves operational clarity for account lifecycle events.
