# 0003. The Strategy pattern for the task order

- Status: Accepted
- Story: ITERA-07 (Stack order), ITERA-08 (Deadline and Balanced)

## Context

FR-5 asks for tasks in the order of what to do first. ITERA-07 adds one order: the priority stack of areas and projects. ITERA-08 adds two more: by deadline, and a balanced order (urgent tasks first, then the stack). The backlog, the board, and the Priority page all show tasks in the order that the user picks.

The order must work in two places:

- In SQL, for a list from the database.
- In PHP, for tasks that are already loaded, for example the tasks of one sprint.

## Decision

Use the Strategy pattern.

- `App\Priority\TaskOrder` is the interface, with `apply(Builder)` for SQL and `sort(Collection)` for loaded tasks.
- `StackOrder`, `DeadlineOrder`, and `BalancedOrder` implement it.
- The `SortingMode` enum stores the user's choice and returns its strategy with `strategy()`.
- `StackOrder::joinStack()` and `StackOrder::stackKey()` hold the stack order, so all three strategies use the same tie-break.

## Consequences

- A page asks the user's `SortingMode` for its strategy and does not know which order it uses.
- A fourth order needs one new class and one new enum case. No page changes.
- Each strategy has the same order twice, in SQL and in PHP. The unit tests in `tests/Unit/Priority` check the PHP order. The feature tests in `tests/Feature/Areas/SortingModeTest.php` check the SQL order.
- `tests/Unit/ArchitectureTest.php` checks that each class in `App\Priority` implements `TaskOrder`.
