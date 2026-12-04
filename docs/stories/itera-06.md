# ITERA-06: Subtasks

> As a student, I want to divide larger tasks into subtasks so that I can see how much of the task I have finished.

- **Sprint:** 2
- **Requirements:** FR-4
- **Pull request:** [#10](https://github.com/MostlyWhat/Itera/pull/10)
- **Status:** Done

## Acceptance criteria

- [x] Users can add optional subtasks under a parent task. A task with no subtasks works as before and shows no progress bar.
    - Tests: `a task has no subtasks and no progress by default`, `users can add subtasks under a task, in order`, `a subtask needs a short title`, `users can mark a subtask done, rename it, and delete it`
- [x] The system calculates the percent complete from the done subtasks, for example 2 of 4 done, 50%.
    - Tests: `the percent complete comes from the done subtasks`, `subtask progress uses the loaded counts` (unit)
- [x] Story points stay on the parent task. Done subtasks do not change the status or the points of the task. The board counts the points only from the Done column.
    - Tests: `done subtasks do not finish the parent task or give it points`

## Implemented features

| Part       | Change                                                                                                       |
| ---------- | ------------------------------------------------------------------------------------------------------------ |
| Database   | `subtasks` (task_id, title, completed, position). Deleting a task deletes its subtasks.                      |
| Model      | `Subtask`. `Task::subtasks()`, `Task::subtaskProgress()`, and the `withSubtaskProgress` scope.               |
| Controller | `SubtaskController` with `store`, `update`, and `destroy`.                                                   |
| Request    | `SaveSubtaskRequest`: a title up to 200 characters. Only members of the task's team can change its subtasks. |
| Routes     | `POST tasks/{task}/subtasks`, `PATCH subtasks/{subtask}`, `DELETE subtasks/{subtask}`.                       |
| Components | `SubtaskList` (a checklist with add and delete) and `SubtaskProgress` (a short bar and the count).           |
| Pages      | The project page, the board, and the sprint page send the subtasks and the progress of each task.            |

## How it works

1. A subtask has no team column. Its team comes from the parent task, so `SaveSubtaskRequest` asks `TaskPolicy` about the parent.
2. A new subtask gets the next `position` under its task.
3. The `withSubtaskProgress` scope adds `subtasks_count` and `completed_subtasks_count` to a task query. `subtaskProgress()` uses these counts, so a list does not load every subtask.
4. `subtaskProgress()` returns `{done, total, percent}`, with the percent rounded down. A task with no subtasks returns null, and the page shows no bar.
5. A subtask that changes to done does not change the parent task. The user moves the parent task on the board, and only Done tasks count as completed points.
6. A project that is archived does not accept new subtasks.

Later change: ITERA-09 moved the subtask list into the task side panel.

## Tests

| File                                                    | What it checks                                                                                                                            |
| ------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Tasks/SubtaskTest.php`                   | Add, validate, check, rename, delete, the percent, the points rule, archived projects, delete with the task, other users, the sprint page |
| `tests/Unit/Models/ModelLogicTest.php`                  | `subtaskProgress()` with counts, and no progress without subtasks                                                                         |
| `resources/js/components/tasks/SubtaskProgress.test.ts` | The count, the screen reader text, and the title                                                                                          |

Run them: `php artisan test --filter=Subtask` and `pnpm run test`

## Consequences

- **Decision:** subtasks give no story points. A sprint counts a task as done only when the whole task is done, so the velocity stays honest.
- **Decision:** the progress comes from counts in SQL, not from loaded subtasks.
- **Easier:** a large task shows its progress on the board without a change to its points.
- **Harder:** a task with all subtasks done is not done by itself. The user must move it to Done. The guide explains this rule.
