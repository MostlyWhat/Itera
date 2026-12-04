# ITERA-04: Weekly sprint selection

> As a student, I want to select tasks for a weekly sprint so that I can decide what work to focus on for the week.

- **Sprint:** 1
- **Requirements:** FR-6, FR-11 (manual target)
- **Pull request:** [#6](https://github.com/MostlyWhat/Itera/pull/6)
- **Status:** Done

## Acceptance criteria

- [x] Users create a sprint that runs from Monday through Sunday.
    - Tests: `users can create a monday to sunday sprint with a goal, a target, and tasks`, `a sprint always ends on the sunday after its monday`, `a team cannot plan the same week twice`, `a sprint rejects an invalid week, goal, or target`
- [x] Users set a sprint goal, choose tasks, and enter a story point target.
    - Tests: `users can change the goal, target, and tasks of a sprint`, `users can create a new task directly in a sprint`, `saving only the tasks keeps the goal and target`, `saving only the goal keeps the tasks`
- [x] A task cannot be in two current or upcoming sprints at the same time.
    - Tests: `a task cannot be in two current or upcoming sprints`, `a task in a current or upcoming sprint is not available for another sprint`, `a task from a past sprint can go into a new sprint`, `done tasks and tasks of another user cannot go into a sprint`

## Implemented features

| Part     | Change                                                                                                                                                                                                                                                                   |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Database | `sprints` (team_id, week_start, week_end, goal, target_points, status, completed_points, review_completed_at), unique on (team_id, week_start). `sprint_commitments` (sprint_id, task_id, task_title, committed_points, closing_status), unique on (sprint_id, task_id). |
| Models   | `Sprint` sets `week_end` six days after `week_start`. `isCurrent()`, `isUpcoming()`, `isPast()`, `isEditable()`, and the `currentOrUpcoming` scope. `Task` has the `availableForSprint` scope.                                                                           |
| Action   | `SyncSprintTasks` makes the commitments of a sprint match a list of task ids, in one transaction.                                                                                                                                                                        |
| Requests | `StoreSprintRequest`, `UpdateSprintRequest`, and `StoreSprintTaskRequest` share `SprintTaskRules`: goal up to 200 characters, target from 1 to 999, and the task rules.                                                                                                  |
| Policy   | `SprintPolicy`: team members can change a sprint only while it is open and its week has not ended.                                                                                                                                                                       |
| Routes   | `GET` and `POST sprints`, `GET` and `PATCH sprints/{sprint}`, `POST sprints/{sprint}/tasks`.                                                                                                                                                                             |
| Pages    | The Sprints page: plan one of the next free weeks, and lists of the current, upcoming, and past sprints. The sprint page: the week, the points meter, the sprint tasks, and the backlog with a search field.                                                             |
| Settings | The Planning settings page sets the first day of the user's week. A sprint starts on that day, Monday by default.                                                                                                                                                        |

## How it works

1. The Sprints page offers the free weeks, from the current week. A team has one sprint for each week (unique index).
2. A new sprint can start empty. The user sets the goal and the target, then adds tasks from the backlog, or makes a new task in the sprint.
3. `SprintTaskRules` checks each task id. It rejects a done task, a task of another team, and a task that `availableForSprint` does not return. The error names the task.
4. `SyncSprintTasks` deletes the commitments that are not in the new list, except done tasks, which stay as the record of the work. It makes a commitment for each new task, with a copy of the title and the points.
5. `PointsMeter` shows the committed points against the target. Over the target, it turns amber and says how many points are over.
6. A past sprint cannot change. `SprintPolicy::update()` checks `isEditable()`, so another user and a past sprint both get 403.

## Tests

| File                                                  | What it checks                                                                                          |
| ----------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Sprints/SprintTest.php`                | Create, validate, update, the one-sprint rule, done tasks, past sprints, other users, the backlog marks |
| `tests/Feature/Models/SprintTest.php`                 | The week end, one sprint for each week, current and upcoming, availability, the copied title and points |
| `tests/Feature/Settings/PlanningTest.php`             | The first day of the week, and sprints that start on Sunday                                             |
| `tests/Unit/Models/ModelLogicTest.php`                | Past, current, and upcoming weeks, `isEditable()`, and committed points with no database                |
| `resources/js/components/sprints/PointsMeter.test.ts` | The meter values, over the target, and no target                                                        |

Run them: `php artisan test --filter=SprintTest`

## Consequences

- **Decision:** a commitment keeps a copy of the task title and points. The sprint shows the copy, and `task_id` becomes null when the task is deleted. Later changes to a task do not change a past sprint. ITERA-10 depends on this.
- **Decision:** a task can be in only one current or upcoming sprint. A task from a past sprint is free again.
- **Easier:** the sprint history and the velocity for ITERA-10 and ITERA-11 come from saved values.
- **Harder:** the title exists in two places. A sprint shows the title from the day the task went into it, also after a rename.
