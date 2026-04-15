# LLM Collaboration Workflow

Framework for implementing any new feature with AI: the AI explains the why and how first, then either the developer or the AI executes each step.

## Principle

- Teach first: explain the goal, concept, and steps before writing code.
- You choose who executes: run it yourself or ask the AI to execute.
- No surprise dumps: break work into steps with explanation and verification.

## Flow (for each feature or improvement)

1. Context: summarize what we are implementing.
2. Why: provide a short reason.
3. Steps: define numbered sub-steps.
4. Handoff: decide who executes the next step.
5. Execute and verify: run the step and validate with tests.

## When You Drive

- Ask: "Explain how X works before we change it."
- Say: "Do the next step" or "I will do this one, you do the next."
- Say: "You can execute it" when you want AI execution.

## When the AI Guides

- Break the feature into small, named steps.
- For each step: explain what, why, then concrete action.
- After each change: run relevant tests or commands.
- Keep progress visible in `project-docs/decisions/` or feature-specific docs.

## References

- Project rules: `project-docs/standards/new-feature-guidelines.md`
- Audit prompt: `project-docs/prompts/audit-feature.md`
