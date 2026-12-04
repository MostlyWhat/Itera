# ITERA-08: Sorting modes

> As a student, I want to choose how the system sorts my tasks so that I can plan based on priority, deadlines, or both.

- **Sprint:** 2
- **Requirements:** FR-5
- **Pull request:** [#12](https://github.com/MostlyWhat/Itera/pull/12)
- **Status:** Done

## Acceptance criteria

- [x] Users can select Stack order, Deadline, or Balanced sorting on the Priority page.
    - Tests: `a new user sorts by the priority stack`, `the page lists the three modes and the saved one`, `an unknown mode is rejected`, `guests cannot change the sorting mode`
- [x] Recommended tasks follow the selected method. Balanced puts overdue tasks first, then tasks due in the next 3 days, and uses the priority stack inside each group.
    - Tests: `each mode sorts the tasks its own way`, `balanced mode puts the stack first among tasks that are not urgent`, `a deadline that is not soon moves up in deadline mode but not in balanced mode`
- [x] The selected method is saved on the user. Overdue tasks show, with their warning, in all three modes.
    - Tests: `the sprint backlog and the board use the saved mode`, `overdue tasks show and are marked in every mode`

## Implemented features

| Part          | Change                                                                                                                                                                                                                   |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Database      | `users.sorting_mode`, a string with the default `stack`.                                                                                                                                                                 |
| Enum          | `SortingMode` (Stack, Deadline, Balanced) with `label()`, `description()`, and `strategy()`.                                                                                                                             |
| Strategies    | `DeadlineOrder` and `BalancedOrder` join `StackOrder` behind `TaskOrder`.                                                                                                                                                |
| Container     | `AppServiceProvider` binds `TaskOrder` to the strategy of the signed-in user's mode.                                                                                                                                     |
| Route         | `PUT priority/mode` (`SortingModeController`).                                                                                                                                                                           |
| Priority page | **How Itera picks** shows the three modes as cards with a one-line explanation. **Your queue** shows the open tasks in the chosen order. When the next sprint has a target, a bar shows how many of the first tasks fit. |
| Sprint page   | The backlog names the mode that sorts it, with a link to the Priority page.                                                                                                                                              |

## How it works

1. The user picks a card. `PUT priority/mode` saves the mode on the user.
2. On the next request, the container reads `users.sorting_mode` and returns `$mode->strategy()`. A guest or a missing value gets `StackOrder`.
3. **Deadline:** the nearest deadline first, so overdue tasks lead. Tasks with no deadline come last. The stack breaks ties.
4. **Balanced:** `BalancedOrder::urgency()` puts each task in a group: 0 overdue, 1 due within `SOON_DAYS` (3) days, 2 the rest. Inside a group, the stack decides, then the deadline.
5. The Priority page, the sprint backlog, and the board all ask for `TaskOrder`, so they show the same order.
6. Every mode marks overdue tasks with the same warning, from `Task::isOverdue()`.

## Tests

| File                                      | What it checks                                                                                                                                                   |
| ----------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Areas/SortingModeTest.php` | The default, the order of each mode in SQL, Deadline against Balanced, overdue tasks, the backlog and the board, validation, guests, the room in the next sprint |
| `tests/Unit/Priority/TaskOrderTest.php`   | `DeadlineOrder::sort()`, `BalancedOrder::sort()`, and the 3 urgency groups at their edges                                                                        |
| `tests/Unit/Enums/EnumTest.php`           | Each mode returns its strategy, and the Balanced text uses `SOON_DAYS`                                                                                           |

Run them: `php artisan test --filter="SortingMode|TaskOrder|EnumTest"`

## Consequences

- **Decision:** the Strategy pattern from ITERA-07. A new mode is one class and one enum case. No page changes.
- **Decision:** the mode is a setting of the user, not of the team. Two members of a shared team can sort the same tasks in different ways.
- **Decision:** `SOON_DAYS` is one constant. The enum description reads it, so the text on the page always matches the rule.
- **Harder:** `BalancedOrder` compares dates with today. Tests freeze the time, so the groups do not change from one day to the next.
