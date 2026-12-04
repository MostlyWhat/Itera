# 0005. Weekly tasks from templates

- Status: Accepted
- Story: ITERA-09

## Context

Students have tasks that come back each week, such as a lab report every Friday. Each week, the task needs its own status, so this week's report can be done while next week's is still to do. Each week's task must also work in a sprint like any other task.

The host (Wasmer Edge) does not run the Laravel scheduler.

## Decision

- `recurrence_templates` stores the title, the description, the story points, and the weekday.
- For each week, `CreateWeeklyTasks` makes a normal row in `tasks`, with `recurrence_template_id` and `recurrence_date`.
- A unique index on (`recurrence_template_id`, `recurrence_date`) stops a second task for the same date.
- The `CreateDueWeeklyTasks` middleware runs the action on each full GET page of a team. Partial Inertia reloads skip it.
- The action starts after the latest `recurrence_date` of the template. A task that the user deleted does not come back.
- An edit of a weekly task also changes the template and the later tasks that are still to do.
- "Stop repeating" deletes the template. The existing tasks stay, without the link.

## Consequences

- A weekly task is a normal task everywhere: on the board, in a sprint, and in the sorting strategies.
- The first page that a user opens in a new week makes that week's tasks. No scheduler is necessary.
- The middleware runs one small query on each page load. The unique index and the start date make a second run do nothing.
- `tests/Feature/Tasks/WeeklyTaskTest.php` checks the generation, the edits, and the deleted tasks.
