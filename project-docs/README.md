# Project Documentation

This folder is the canonical project knowledge base for engineers and LLM coding assistants.

## Goals

- Preserve architecture and implementation decisions with clear rationale.
- Keep delivery standards and workflows in a single, versioned location.
- Improve consistency and reduce onboarding time for human and AI contributors.

## Directory Map

- `decisions/`: Decision records and implementation notes.
- `standards/`: Engineering standards and non-negotiable rules.
- `playbooks/`: Repeatable execution workflows.
- `prompts/`: Reusable prompt templates for structured AI tasks.
- `roadmap/`: Planned improvements and sequencing notes.

## Contributor Workflow

1. Read relevant `standards/` before starting work.
2. Start from the relevant `decisions/adr-*.md` record, then review related supporting records.
3. Execute using `playbooks/` and `prompts/` when applicable.
4. Document major changes in `decisions/` after implementation.

## Decision Record Template

Use the following structure for new decision entries:

- **Decision:** What was chosen.
- **Context:** Why this decision is needed.
- **Alternatives:** Which options were evaluated.
- **Trade-offs:** Benefits and accepted limitations.
- **Impact:** Affected systems, migrations, and test implications.

Use file naming format: `adr-XXX-short-kebab-case-title.md` (for example `adr-007-cache-layer-for-price-feeds.md`).
Start from `project-docs/decisions/adr-template.md` when creating a new ADR.

## Documentation Quality Bar

- Keep language concise and implementation-focused.
- Prefer explicit examples over abstract guidance.
- Update docs in the same change where architecture behavior changes.
