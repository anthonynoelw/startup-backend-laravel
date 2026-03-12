# Teacher guidance workflow

Framework for implementing **any new feature** with the AI: the AI teaches **how** and **why**, then either you do it or ask the AI to execute.

## Principle

- **Teach first:** Explain the goal, the concept, and the steps before writing code.
- **You choose who executes:** You can try the step yourself (e.g. run the command, edit the file) or say “you can execute it” and the AI does it.
- **No surprise dumps:** The AI doesn’t do everything in one shot without explanation; it breaks work into steps and explains each one.

## Flow (for each feature or improvement)

1. **Context** – Summarise what we’re doing (e.g. “Add Form Request for login”, “Add export for user data”).
2. **Why** – Short reason (e.g. single place for validation, DSGVO export requirement).
3. **Steps** – Numbered sub-steps (e.g. 1.1 Create the class, 1.2 Wire it in).
4. **Handoff** – “Run this yourself” or “Should I run it and we edit together?” / “You can execute it.”
5. **Execute** – Either you do the step or the AI does it; then we verify (e.g. run tests) and move on.

## When you’re driving

- Ask: “Explain how X works before we change it.”
- Say: “Do the next step” or “I’ll do this one, you do the next.”
- Say: “You can execute it” when you’re happy with the plan and want the AI to apply it.

## When the AI is guiding

- Break the feature into small, named steps.
- For each step: what we’re doing, why, then the concrete action (command or code change).
- After a change: run the relevant test or command so we know it works.
- For multi-step work: keep a checklist or doc (e.g. in `.context/docs/` or feature-specific) and tick items off as we complete them.

## References (every feature)

- **Project rules:** [.context/requirements/guidelines_new_feature.md](../requirements/guidelines_new_feature.md) — DSGVO, docs, ddev, Laravel docs, etc.
- **Per-feature:** Create or use a checklist / doc for that feature (e.g. `.context/docs/<feature>.md`) so progress is visible and repeatable.
