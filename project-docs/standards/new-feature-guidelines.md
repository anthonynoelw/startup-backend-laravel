# New Feature Guidelines

## Compliance and Security

- All features must be DSGVO compliant.
- Any new user data must be exportable per user.
- Error responses must remain generic and must not enable user enumeration.

## Implementation Standards

- Validate against official Laravel documentation before implementation.
- Use Boost MCP documentation tooling before coding.
- Use `ddev`-prefixed project commands (for example `ddev npm run build`).
- Apply appropriate throttling to all new sensitive routes.
- For password validation, use `Password::defaults()` with `Illuminate\Validation\Rules\Password`.

## Documentation Standards

- Reference project-wide guidance in `/.github/copilot-instructions.md`.
- Follow language and translation guidance in `project-docs/decisions/add-language.md`.
- Add a new ADR in `project-docs/decisions/` for significant architecture or behavior changes.

## Template-Specific Requirements

- Email Blade templates must start with `{{-- blade-formatter-disable --}}`.

## Collaboration Rule

- If requirements are ambiguous, align with the user before writing code.
