# ADR-006: ULID and Prunable Model Pattern

## Decision

Standardize models on ULID identifiers with soft delete and pruning support.

## Context

The project needs consistent model identity, predictable deletion semantics, and manageable long-term data lifecycle behavior.

## Alternatives

- Auto-increment integer identifiers.
- Soft deletes without pruning.
- Mixed identifier and lifecycle patterns per model.

## Trade-offs

- **Benefits:** Consistent model patterns, cleaner lifecycle management, improved long-term maintainability.
- **Costs:** Migration discipline and stricter model conventions.

## Implementation

- Models use `HasUlids`, `SoftDeletes`, and `Prunable` where required.
- Retention behavior is configured and enforced through pruning logic.

## Impact

- Reduces model-level inconsistency.
- Improves predictability of archival and deletion workflows.
