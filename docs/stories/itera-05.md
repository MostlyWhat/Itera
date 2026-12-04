# ITERA-05: Kanban board

> As a student, I want to move tasks on a Kanban board so that I can see what I have started and completed.

- **Sprint:** 1
- **Requirements:** FR-7, NFR-3 (keyboard alternative to drag and drop)
- **Pull request:** [#7](https://github.com/MostlyWhat/Itera/pull/7)
- **Status:** Done

## Acceptance criteria

- [x] The sprint tasks show in To Do, In Progress, and Done columns.
    - Tests: `the dashboard shows the sprint tasks in to do, in progress, and done`, `the dashboard has no board without a sprint this week`
- [x] Users move tasks between columns, and the status saves.
    - Tests: `moving a card saves the status and the board shows it after a reload`, `moving a card to done sets the completion time and back clears it`, `a move needs a known status`
- [x] After a reload, each task shows in the correct column.
    - Tests: `moving a card saves the status and the board shows it after a reload`, `users cannot move the tasks of another user`

## Implemented features

| Part       | Change                                                                                                                                                                                            |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Query      | `CurrentSprintBoard` finds the sprint whose week contains today. It returns the sprint summary, one card for each commitment, and the three columns. It returns null when no sprint covers today. |
| Controller | `DashboardController` sends the board to the dashboard. `TaskStatusController` saves a move.                                                                                                      |
| Request    | `UpdateTaskStatusRequest` asks `TaskPolicy` first, so another user gets 403. Then it accepts only `todo`, `in_progress`, or `done`.                                                               |
| Route      | `PATCH tasks/{task}/status`.                                                                                                                                                                      |
| Page       | The dashboard (**This week**): the header with the goal and a "Done this week" meter, the week strip, and the board.                                                                              |
| Board      | Three columns with the task count and the points. Each card shows the title, points, project, deadline, and subtask progress.                                                                     |
| Keyboard   | Arrow buttons on each card move it one column. A screen reader hears each move, for example "Read the manual moved to In Progress."                                                               |

## How it works

1. `CurrentSprintBoard::for()` loads this week's sprint with its commitments and tasks. It sorts the cards with the user's `TaskOrder` strategy (ITERA-07 and ITERA-08).
2. A drag or an arrow button moves the card on screen at once.
3. Inertia sends `PATCH tasks/{task}/status`. The `Task` model sets `completed_at` for Done and clears it for the other columns.
4. The new page props replace the local state. If the save fails, the card goes back to its saved column.
5. An `aria-live` region on the dashboard says each move.
6. With no sprint this week, the dashboard shows **Plan this week**. With an empty sprint, it shows **Add tasks**.

## Tests

| File                                  | What it checks                                                                                                       |
| ------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Sprints/BoardTest.php` | The columns, no board without a sprint, the setup steps, a saved move, `completed_at`, invalid statuses, other users |
| `tests/Feature/DashboardTest.php`     | Guests, the dashboard for a user, and the team invitations on the dashboard                                          |

Run them: `php artisan test --filter="BoardTest|DashboardTest"`

## Consequences

- **Decision:** the status lives on the task, not on the commitment. The board, the project page, and the Priority page show the same status.
- **Decision:** the card moves before the server answers. The board feels fast, and the next props from the server correct a failed save.
- **Decision:** every drag has a button. NFR-3 asks for a way without a mouse, and the buttons also work on touch screens.
- **Harder:** a task in a past sprint keeps its live status. ITERA-10 saves the result of each commitment in `closing_status`, so the review of a past week stays fixed.
