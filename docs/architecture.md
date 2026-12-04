# Architecture

Itera is one Laravel application. Laravel handles the routes, the rules, and the data. Inertia sends each page to Svelte as a component name and its props. There is no separate JSON API.

This document explains the layers, the path of one request, and the design patterns. The reasons for the larger choices are in the [decision records](decisions/README.md). The tables are in the [data model](data-model.md).

## Layers

```mermaid
flowchart LR
    Browser["Svelte page<br/>resources/js/pages"] -->|Inertia visit or form| Route["Route<br/>routes/web.php"]
    Route --> MW["Middleware<br/>team membership,<br/>weekly tasks"]
    MW --> Req["Form request<br/>app/Http/Requests"]
    Req --> Ctrl["Controller<br/>app/Http/Controllers"]
    Ctrl --> Pol["Policy<br/>app/Policies"]
    Ctrl --> Act["Action<br/>app/Actions"]
    Ctrl --> Qry["Query<br/>app/Queries"]
    Act --> Model["Model<br/>app/Models"]
    Qry --> Model
    Model --> DB[("Database")]
    Ctrl -->|Inertia::render| Browser
```

| Layer        | Folder                    | Job                                                                                    |
| ------------ | ------------------------- | -------------------------------------------------------------------------------------- |
| Page         | `resources/js/pages`      | Shows the props from the server. Sends forms with Inertia `<Form>`.                    |
| Component    | `resources/js/components` | Reusable Svelte parts. `components/ui` holds the shadcn-svelte primitives.             |
| Route        | `routes/web.php`          | Maps a URL to a controller. All app routes are under `{current_team}`.                 |
| Middleware   | `app/Http/Middleware`     | Checks team membership, makes due weekly tasks, and repairs `back()` for Safari.       |
| Form request | `app/Http/Requests`       | Validates and cleans the input before the controller gets it.                          |
| Policy       | `app/Policies`            | Decides if the user can see or change a record.                                        |
| Controller   | `app/Http/Controllers`    | Joins the steps: authorize, call an action or a query, then render a page or redirect. |
| Action       | `app/Actions`             | One change to the data, often in a transaction. For example, `CompleteSprintReview`.   |
| Query        | `app/Queries`             | One read that a page needs. For example, `CurrentSprintBoard`.                         |
| Sorting      | `app/Priority`            | The task order strategies (FR-5).                                                      |
| Model        | `app/Models`              | Eloquent models, relations, scopes, and rules that use only the model's own data.      |
| Enum         | `app/Enums`               | Fixed sets of values with their labels.                                                |

The domain layers (actions, queries, sorting, models, and enums) do not use the HTTP layer. `tests/Unit/ArchitectureTest.php` checks this rule.

## One request

This example is a student who marks a task as done on the board.

1. Svelte sends `PATCH /{team}/tasks/{task}/status` with Inertia. Wayfinder makes the URL from the route name, so the frontend has no URL strings.
2. `EnsureTeamMembership` checks that the user is a member of the team in the URL. Otherwise the response is 403.
3. `UpdateTaskStatusRequest::authorize()` asks `TaskPolicy` if the user can update the task. A task of another team gives 403.
4. The same form request validates the new status against the `TaskStatus` enum.
5. `TaskStatusController` saves the status and redirects back. `RememberInertiaPage` makes sure that "back" is the board, also in Safari.
6. Inertia loads the new props, and Svelte updates only the parts that changed.

Some controllers call `Gate::authorize()` themselves, for example `SprintReviewController`. Both ways use the same policy.

## Team scoping

Every app URL starts with the team slug: `/{current_team}/sprints`. Each user has a personal team, and can join other teams.

- `EnsureTeamMembership` stops a user who is not a member. It also makes the team in the URL the current team.
- `SetTeamUrlDefaults` fills in the slug, so `route('sprints.index')` works without it.
- Each policy checks that the record belongs to a team of the user. A record of another team gives 403, not 404.

## Design patterns

| Pattern             | Where                                                     | Why                                                                                                                                                |
| ------------------- | --------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| Strategy            | `app/Priority/TaskOrder` and 3 classes                    | The backlog, the board, and the Priority page sort tasks without knowing the method. [ADR 0003](decisions/0003-strategy-pattern-for-task-order.md) |
| Action class        | `app/Actions`                                             | One change has one home. Controllers stay short, and tests can call the action directly.                                                           |
| Query object        | `app/Queries`                                             | A page read with joins and grouping stays out of the controller.                                                                                   |
| Form request        | `app/Http/Requests`                                       | Validation and input cleanup run before the controller.                                                                                            |
| Policy              | `app/Policies`                                            | One place decides access for each model.                                                                                                           |
| Enum with label     | `app/Enums`                                               | A status has one list of values and one label for each value. The frontend gets the label.                                                         |
| Data object         | `app/Data`                                                | Read-only shapes such as `UserTeam`, sent to the frontend.                                                                                         |
| Trait               | `app/Concerns/Archivable`                                 | Areas and projects share the archive behavior.                                                                                                     |
| Snapshot            | `sprint_commitments`                                      | A sprint keeps the title and points of each task from that week. [ADR 0004](decisions/0004-sprint-commitment-snapshots.md)                         |
| Template and copies | `recurrence_templates` and `tasks.recurrence_template_id` | A weekly task makes one normal task for each week. [ADR 0005](decisions/0005-weekly-tasks-from-templates.md)                                       |

## Frontend

- **Pages** are in `resources/js/pages`, with the same folders as the controllers.
- **Routes** come from Wayfinder. `resources/js/routes` and `resources/js/actions` are generated and not in Git.
- **State** is in Svelte 5 runes (`$state`, `$derived`). Shared state, such as the theme, is in `resources/js/lib/*.svelte.ts`.
- **Forms** use the Inertia `<Form>` component. The server returns the validation errors.
- **Design** uses Tailwind CSS 4 and shadcn-svelte. Icons come from `carbon-icons-svelte`.

## Tests

The test levels and the commands are in [Testing](testing.md).
