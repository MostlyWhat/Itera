# ITERA-09: Weekly recurring tasks

> As a student, I want to repeat regular tasks each week so that I do not need to enter the same responsibility again.

- **Sprint:** 2
- **Requirements:** FR-10, NFR-4
- **Pull request:** [#14](https://github.com/MostlyWhat/Itera/pull/14)
- **Status:** Done

## Acceptance criteria

- [x] Users select a weekday for a task to repeat.
    - Tests: `users can make a task repeat on a weekday`, `a weekday that already passed this week starts next week`, `a one-off task can start to repeat from the edit panel`, `a repeat day must be a weekday`
- [x] Itera makes a new task for each scheduled week without duplicates.
    - Tests: `running the weekly job again makes no duplicate tasks`, `the database refuses a second task for the same week`, `a new week makes its task when the user opens a page`, `a deleted weekly task does not come back`
- [x] Each weekly task is its own row, with its own status. Finishing this week does not finish next week.
    - Tests: `each weekly task keeps its own status`, `editing a weekly task changes the later open weeks too`, `editing an earlier week leaves a later week that is done`, `stopping a weekly task keeps its past tasks`

## Implemented features

| Part        | Change                                                                                                                                                                                                                                                              |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Database    | `recurrence_templates` (project_id, title, description, weekday, story_points). `tasks.recurrence_template_id` (null on delete) and `tasks.recurrence_date`, unique together.                                                                                       |
| Action      | `CreateWeeklyTasks` makes the missing tasks of each template for the next 14 days (`WINDOW_DAYS`).                                                                                                                                                                  |
| Middleware  | `CreateDueWeeklyTasks` runs the action for the current team before each full GET page.                                                                                                                                                                              |
| Request     | `SaveTaskRequest` takes `repeat_weekday`, from 0 (Sunday) to 6 (Saturday).                                                                                                                                                                                          |
| Controllers | `TaskController` makes and edits weekly tasks. `RecurrenceTemplateController::destroy()` stops the repeat.                                                                                                                                                          |
| Route       | `DELETE weekly/{recurrenceTemplate}`.                                                                                                                                                                                                                               |
| Task panel  | `TaskPanel` is one side panel for a new or an existing task: **About the task**, **Plan** (with **Repeat**), **Subtasks**, and a fixed footer with **Delete**, **Cancel**, and **Save task**. A weekly task shows a **Weekly · Friday** tag and **Stop repeating**. |
| Lists       | The project page marks weekly tasks with their day. Board cards show a repeat icon.                                                                                                                                                                                 |

## How it works

1. The user chooses **Every Friday** in the task panel. `TaskController::store()` makes the template and calls `CreateWeeklyTasks::forTemplate()` at once.
2. The action finds the dates on the template's weekday in the next 14 days. It starts after the latest `recurrence_date` of the template, so a task that the user deleted does not come back.
3. Each date gets a normal row in `tasks`. The unique index on (`recurrence_template_id`, `recurrence_date`) stops a second row, also when two requests run at the same time.
4. The host has no scheduler. `CreateDueWeeklyTasks` runs the action on each full GET page of a team, so the first page in a new week makes that week's task. Partial Inertia reloads skip it.
5. An edit of a weekly task also changes the template and the later tasks that are not done. Done weeks keep their values.
6. A one-off task with a repeat day moves to the next date on that day, and becomes the first task of the template.
7. **Stop repeating** deletes the template. The tasks stay, and their `recurrence_template_id` becomes null.

## Tests

| File                                     | What it checks                                                                                                                                                                                                |
| ---------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Tasks/WeeklyTaskTest.php` | Make a weekly task, a past weekday, no duplicates, the unique index, deleted tasks, a new week on page load, separate status, the project tag, edits, a one-off task, stop repeating, validation, other users |

Run them: `php artisan test --filter=WeeklyTask`

## Consequences

- **Decision:** a template makes normal tasks. A weekly task works in a sprint, on the board, and in every sorting mode with no special code.
- **Decision:** the database index stops duplicates, not only the code. NFR-4 asks for data that stays correct when two requests run together.
- **Decision:** run on page load, because the host does not run the Laravel scheduler. The action does nothing when the tasks exist, so a second run costs one small query.
- **Decision:** one side panel replaces three dialogs, so no dialog opens on top of another dialog.
- **Harder:** the action starts from today. A user who opens no page for three weeks gets the tasks from today on, not the tasks of the missed weeks. This is on purpose, because those weeks are in the past.
