# Decision records

Each record explains one technical decision: the problem, the choice, and what follows from it. A new decision gets the next number. A changed decision gets a new record, and the old record gets the status "Replaced by 00NN".

| Number                                          | Decision                                        | Status   |
| ----------------------------------------------- | ----------------------------------------------- | -------- |
| [0001](0001-inertia-monolith.md)                | One Laravel app with Inertia and Svelte, no API | Accepted |
| [0002](0002-team-scoped-urls.md)                | Team-scoped URLs and policies                   | Accepted |
| [0003](0003-strategy-pattern-for-task-order.md) | The Strategy pattern for the task order         | Accepted |
| [0004](0004-sprint-commitment-snapshots.md)     | Sprint commitments keep a snapshot              | Accepted |
| [0005](0005-weekly-tasks-from-templates.md)     | Weekly tasks from templates                     | Accepted |
| [0006](0006-testing-levels.md)                  | Feature tests first, then unit and frontend     | Accepted |

## Template

```markdown
# 00NN. Title

- Status: Proposed, Accepted, or Replaced by 00NN
- Story: ITERA-NN

## Context

The problem and the facts that limit the choice.

## Decision

What we do.

## Consequences

What gets better, what gets harder, and what to watch.
```
