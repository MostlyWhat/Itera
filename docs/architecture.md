# Architecture

Itera is one Laravel application. Laravel handles the routes, the rules, and the data. Inertia sends each page to Svelte as a component name and its props. There is no separate JSON API.

This document explains the layers, the path of one request, and the design patterns. Each [user story](stories/README.md) explains its decisions and their consequences. The tables are in the [data model](data-model.md).

## MVC and MVP

The first main pattern is **Model–View–Controller (MVC)**, the pattern of Laravel. Inertia makes the controller work like the presenter of **Model–View–Presenter (MVP)**.

| Role                   | In Itera                                           | Job                                                                                   |
| ---------------------- | -------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Model                  | `app/Models`, with `app/Actions` and `app/Queries` | The data, the relations, and the rules. No model knows about HTTP or pages.           |
| View                   | `resources/js/pages` and `resources/js/components` | Svelte components. They show the props and send forms. They do not query data.        |
| Controller / Presenter | `app/Http/Controllers`                             | Takes the request, calls the model layer, and gives the view a prepared set of props. |

Why the controller is also a presenter:

- A classic Laravel controller returns a Blade template, and the template can read the models.
- In Itera, the controller returns `Inertia::render('sprints/Review', [...])` with plain arrays. It formats the dates, counts the points, and adds the labels.
- The Svelte page gets only those props. It cannot load a model or run a query, so it is a passive view, as in MVP.
- A user action in the view goes back through a route to a controller. The view never changes a model directly.

Example: `SprintReviewController::show()` loads the sprint, splits the commitments into done and unfinished, asks `TargetSuggestion` for a target, and sends the result to `pages/sprints/Review.svelte`.

Why one app and not a separate frontend with a JSON API:

- One deploy, one session, and one place for validation and access rules.
- Wayfinder generates TypeScript functions for the routes, so a renamed route breaks the frontend build, not the running app.
- Feature tests check a full request, with the page props (`assertInertia`).
- A mobile app in the future needs new API routes. The actions and queries stay usable for them.

## Strategy pattern

The second main pattern is **Strategy**. It sorts the tasks in the order that the user picks (FR-5). [ITERA-07](stories/itera-07.md) adds it, and [ITERA-08](stories/itera-08.md) adds two more strategies.

```mermaid
classDiagram
    class TaskOrder {
        <<interface>>
        +apply(Builder query) Builder
        +sort(Collection tasks) Collection
    }
    class StackOrder {
        +joinStack(Builder query)$ Builder
        +stackKey(Task task)$ list
    }
    class DeadlineOrder
    class BalancedOrder {
        +SOON_DAYS = 3
        +urgency(Task task)$ int
    }
    class SortingMode {
        <<enum>>
        Stack
        Deadline
        Balanced
        +strategy() TaskOrder
    }
    TaskOrder <|.. StackOrder
    TaskOrder <|.. DeadlineOrder
    TaskOrder <|.. BalancedOrder
    SortingMode ..> TaskOrder : returns
    CurrentSprintBoard ..> TaskOrder : uses
```

| Role               | In Itera                                                                                                            | Job                                                                                            |
| ------------------ | ------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Strategy interface | `App\Priority\TaskOrder`                                                                                            | One contract: `apply()` sorts a database query, `sort()` sorts tasks already loaded.           |
| Strategies         | `StackOrder`, `DeadlineOrder`, `BalancedOrder`                                                                      | One sorting method each. `StackOrder` also gives the stack order that the others use for ties. |
| Choice             | `App\Enums\SortingMode`, saved in `users.sorting_mode`                                                              | Maps the user's choice to its strategy with `strategy()`.                                      |
| Context            | `CurrentSprintBoard` (the board), `PriorityController` (the Priority page), `SprintController` (the sprint backlog) | Ask for a `TaskOrder` and use it, without knowing which one.                                   |

How a page gets its strategy:

1. `AppServiceProvider` binds `TaskOrder` in the service container.
2. On each request, the binding reads the signed-in user's `sorting_mode` and returns `$mode->strategy()`. A guest gets `StackOrder`.
3. A class asks for `TaskOrder` in its constructor, for example `CurrentSprintBoard::__construct(TaskOrder $order)`.
4. The class calls `$order->sort($tasks)` or `$order->apply($query)`.

Why Strategy:

- A new sorting method is one new class and one new enum case. The board, the backlog, and the Priority page do not change.
- Each method is a small class with one job, so a unit test can check it alone (`tests/Unit/Priority/TaskOrderTest.php`).
- `tests/Unit/ArchitectureTest.php` checks that every class in `App\Priority` implements `TaskOrder`.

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

| Pattern             | Where                                                     | Why                                                                                                                                       |
| ------------------- | --------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| MVC / MVP           | Models, Svelte pages, controllers                         | The controller prepares the props, and the page only shows them. See [MVC and MVP](#mvc-and-mvp).                                         |
| Strategy            | `app/Priority/TaskOrder` and 3 classes                    | The backlog, the board, and the Priority page sort tasks without knowing the method. See [Strategy pattern](#strategy-pattern).           |
| Action class        | `app/Actions`                                             | One change has one home. Controllers stay short, and tests can call the action directly.                                                  |
| Query object        | `app/Queries`                                             | A page read with joins and grouping stays out of the controller.                                                                          |
| Form request        | `app/Http/Requests`                                       | Validation and input cleanup run before the controller.                                                                                   |
| Policy              | `app/Policies`                                            | One place decides access for each model.                                                                                                  |
| Enum with label     | `app/Enums`                                               | A status has one list of values and one label for each value. The frontend gets the label.                                                |
| Data object         | `app/Data`                                                | Read-only shapes such as `UserTeam`, sent to the frontend.                                                                                |
| Trait               | `app/Concerns/Archivable`                                 | Areas and projects share the archive behavior.                                                                                            |
| Snapshot            | `sprint_commitments`                                      | A sprint keeps the title and points of each task from that week. See [ITERA-04](stories/itera-04.md) and [ITERA-10](stories/itera-10.md). |
| Template and copies | `recurrence_templates` and `tasks.recurrence_template_id` | A weekly task makes one normal task for each week. See [ITERA-09](stories/itera-09.md).                                                   |

## Frontend

- **Pages** are in `resources/js/pages`, with the same folders as the controllers.
- **Routes** come from Wayfinder. `resources/js/routes` and `resources/js/actions` are generated and not in Git.
- **State** is in Svelte 5 runes (`$state`, `$derived`). Shared state, such as the theme, is in `resources/js/lib/*.svelte.ts`.
- **Forms** use the Inertia `<Form>` component. The server returns the validation errors.
- **Design** uses Tailwind CSS 4 and shadcn-svelte. Icons come from `carbon-icons-svelte`.

## Load time

The page shows first, and the heavy data comes after it. The browser downloads less on the first visit.

| Technique      | Where                                                                                     | Effect                                                                                                         |
| -------------- | ----------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Deferred props | `board` and `setup` (dashboard), `tasks` (Priority), `sprints` and `suggestion` (History) | The first response has the page frame. A second request loads the data. `Inertia::defer()` on the server.      |
| Skeletons      | `components/skeletons/BoardSkeleton.svelte` and `ListSkeleton.svelte`                     | `<Deferred>` shows a skeleton of the same size while the data loads, so the page does not jump.                |
| Partial reload | The board move, the Priority mode, and the stack order                                    | A save sends `only: [...]`, so the deferred data comes back in the same response and no skeleton flashes.      |
| Code splitting | Each page in `resources/js/pages`                                                         | Vite builds each page as its own file. The browser loads only the page that it shows.                          |
| WOFF2 fonts    | `resources/fonts`                                                                         | The two font files are 184 KB, not 389 KB as TTF.                                                              |
| Gzip and cache | `scripts/wasmer/stage.sh` and `scripts/wasmer/router.php`                                 | Text assets go out gzip-compressed with a one-year `immutable` cache. See [Deployment](deployment.md#caching). |

On the first visit, the app script, the shared script, the CSS, and the main font come to about 226 KB. Before this work, they were about 831 KB.

Why deferred props and not a JSON API with client loading:

- The controller still prepares the props, so the MVP split stays the same, and the policies and the tests stay on the server.
- `Inertia::defer()` puts a group of props in one second request. The board and the setup steps share one board query.
- A save that changes deferred data asks for it with `only`, so the user never sees the skeleton after a change.

## Tests

The test levels and the commands are in [Testing](testing.md).
