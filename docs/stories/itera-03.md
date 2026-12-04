# ITERA-03: Tasks with deadlines and story points

> As a student, I want to add tasks with deadlines and story points so that I can keep track of the work I need to complete.

- **Sprint:** 1
- **Requirements:** FR-3
- **Pull request:** [#5](https://github.com/MostlyWhat/Itera/pull/5)
- **Status:** Done

## Acceptance criteria

- [x] Users create and edit tasks under a project.
    - Tests: `users can create a task with story points and a deadline`, `a task can be created without story points or a deadline`, `users can edit a task`, `users can delete a task`, `users cannot add a task to an archived project`
- [x] Users give parent tasks story points: 1, 2, 3, 5, 8, 13, or 21.
    - Tests: `every allowed story point value is accepted`, `a task rejects invalid input`, `story points are stored as the allowed values`
- [x] Users set deadlines, and the app shows overdue tasks.
    - Tests: `the project page lists its tasks and marks overdue tasks`, `a task is overdue only when the deadline has passed and it is not done`, `the project list shows open and overdue task counts for each project`

## Implemented features

| Part     | Change                                                                                                                                                                      |
| -------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Database | `tasks` (project_id, title, description, status, story_points, due_date, completed_at).                                                                                     |
| Enums    | `TaskStatus` (To Do, In Progress, Done) and `StoryPoints` (1, 2, 3, 5, 8, 13, 21).                                                                                          |
| Model    | `Task::isOverdue()`, the `overdue` scope, and the `inListOrder` scope: open tasks first, then by deadline.                                                                  |
| Request  | `SaveTaskRequest`: a title (required, at most 200 characters), an optional description, optional Fibonacci points, an optional date, and a known status.                    |
| Policy   | `TaskPolicy`: only members of the task's team can change it.                                                                                                                |
| Routes   | `GET projects`, `GET projects/{project}`, `POST projects/{project}/tasks`, `PATCH tasks/{task}`, `DELETE tasks/{task}`.                                                     |
| Pages    | The Projects page: the projects in groups by area, with open and overdue counts. The project page: the task list, with the deadline in red and a warning icon when overdue. |

## How it works

1. `GET projects` opens the first active project. The project list on the left shows each project's open and overdue counts.
2. A new task starts as **To Do**, with no completion date.
3. `SaveTaskRequest` accepts only the values of the `StoryPoints` enum, so 4 or 34 fail with a field error.
4. `Task::isOverdue()` is true when the deadline is before today and the status is not Done. The `overdue` scope gives the same result in SQL, and a test checks that the two agree.
5. When the status changes to Done, the model sets `completed_at`. When it changes back, the model clears it.
6. A task cannot go into an archived project or a project in an archived area. `TaskController::store()` checks this.

Later changes: ITERA-06 adds subtasks, and ITERA-09 replaces the task dialogs with one side panel (`TaskPanel`).

## Tests

| File                                   | What it checks                                                                                                   |
| -------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Tasks/TaskTest.php`     | Create, edit, delete, every point value, invalid input, descriptions, archived projects, other users, the counts |
| `tests/Feature/Models/TaskTest.php`    | Default status, point values, overdue rules, `completed_at`, list order, delete with the project                 |
| `tests/Unit/Models/ModelLogicTest.php` | `isOverdue()` and subtask progress with no database                                                              |
| `tests/Unit/Enums/EnumTest.php`        | The story point values and the status labels                                                                     |

Run them: `php artisan test --filter=TaskTest`

## Consequences

- **Decision:** story points use the Fibonacci scale from 1 to 21. A larger gap at the top shows that a big estimate is less exact. The `StoryPoints` enum is the only list of values.
- **Decision:** only parent tasks have story points. ITERA-06 keeps this rule for subtasks.
- **Easier:** the overdue rule is in one model method and one scope, so the board, the Priority page, and the sorting modes all mark the same tasks.
- **Harder:** the overdue rule exists twice, in PHP and in SQL. The test `the overdue scope matches isOverdue` keeps them the same.
