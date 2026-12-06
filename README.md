# Itera

[![Tests](https://github.com/MostlyWhat/Itera/actions/workflows/tests.yml/badge.svg)](https://github.com/MostlyWhat/Itera/actions/workflows/tests.yml)

Itera is a personal Agile planner for college students that can also be used for work and everyday life. Users organize their work as Areas, Projects, Tasks, and Subtasks, give tasks story points, and plan a Monday-to-Sunday sprint.

Live app: <https://itera.wasmer.app>

## Tech stack

- Laravel 13 (PHP 8.5), Fortify, Wayfinder
- Inertia 3, Svelte 5, TypeScript
- Tailwind CSS 4, shadcn-svelte, Vite+
- PostgreSQL in production, SQLite for local development
- Pest for PHP tests, Vitest and Testing Library for frontend tests, Pest browser tests with Playwright, pnpm for JavaScript packages
- Wasmer Edge for hosting, GitHub Actions for CI/CD

## Quick start

### With Docker

You need [Docker](https://docs.docker.com/get-docker/) only.

```bash
docker build -t itera-dev .
docker run --rm -p 8000:8000 -p 5173:5173 itera-dev
```

Then open <http://localhost:8000>. See [Development](docs/development.md#docker) for details.

### On your computer

You need PHP 8.5, Composer, Node.js 24, and pnpm.

```bash
composer setup
php artisan db:seed
composer run dev
```

Both ways add a local admin account. See [Development](docs/development.md#local-admin-account) for the login.

## Architecture overview

Itera is one Laravel application. Laravel handles the routes, the rules, and the data. Inertia sends each page to Svelte as a component name and its props, so there is no separate JSON API.

```mermaid
flowchart LR
    Page["Svelte page"] -->|Inertia request| Route["Route"]
    Route --> MW["Middleware<br/>team check"]
    MW --> Req["Form request<br/>validation"]
    Req --> Ctrl["Controller"]
    Ctrl --> Pol["Policy<br/>access"]
    Ctrl --> Act["Action<br/>one change"]
    Ctrl --> Qry["Query<br/>one page read"]
    Act --> DB[("PostgreSQL /<br/>SQLite")]
    Qry --> DB
    Ctrl -->|"Inertia::render(props)"| Page
```

- **Backend:** controllers stay short. Changes go to `app/Actions`, page reads go to `app/Queries`, and access rules go to `app/Policies`.
- **Frontend:** Svelte pages in `resources/js/pages` show the props and send forms. On a phone, the app uses a tab bar, a top bar, and bottom sheets ([ITERA-12](docs/stories/itera-12.md)).
- **Load time:** a page shows first with a skeleton, and its main data loads in a second request. Built assets go out gzip-compressed with a one-year cache. See [Load time](docs/architecture.md#load-time).
- **Teams:** each URL starts with the team slug, and each policy checks the team, so one team never sees the data of another team.
- **Rule check:** `tests/Unit/ArchitectureTest.php` makes sure that the domain layers do not use the HTTP layer.

The full layer table and the path of one request are in [Architecture](docs/architecture.md).

## Design patterns

| Pattern       | Where                                                                               | Why Itera uses it                                                                                                                                                                                 |
| ------------- | ----------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **MVC / MVP** | Models, controllers, Svelte pages                                                   | The controller prepares plain props, and the Svelte page only shows them. The page cannot query the database, so the rules stay on the server and feature tests check the full request.           |
| **Strategy**  | `app/Priority`: `TaskOrder` with `StackOrder`, `DeadlineOrder`, and `BalancedOrder` | The user picks how Itera sorts tasks (FR-5). The board, the backlog, and the Priority page ask for a `TaskOrder` and do not know which one. A new sort method is one new class and one enum case. |
| Action class  | `app/Actions`                                                                       | One change to the data has one home, often in a transaction. Tests can call it directly.                                                                                                          |
| Query object  | `app/Queries`                                                                       | A page read with joins and grouping stays out of the controller.                                                                                                                                  |
| Policy        | `app/Policies`                                                                      | One place decides access for each model.                                                                                                                                                          |
| Snapshot      | `sprint_commitments`                                                                | A past sprint keeps the title and points of each task from that week, so history does not change later.                                                                                           |

The two main patterns are MVC/MVP and Strategy. [Architecture](docs/architecture.md#design-patterns) explains all 11 patterns, with diagrams.

## Testing

| Level                 | Tool                | What it checks                                                                                |
| --------------------- | ------------------- | --------------------------------------------------------------------------------------------- |
| Feature (integration) | Pest                | One HTTP request: the response, the Inertia props, the database, and access                   |
| Unit                  | Pest                | One class alone: sort strategies, enums, listeners, and architecture rules                    |
| Frontend              | Vitest              | Svelte components and TypeScript helpers                                                      |
| Browser               | Pest and Playwright | Real pages in Chromium at phone and computer size, keyboard use, and axe accessibility checks |

Error handling has its own tests: invalid input, other teams (403), missing pages (404), server errors (500), maintenance (503), expired pages (419), a lost network, and a broken database on `/up`. CI fails when the PHP coverage is below 95 %.

```bash
composer ci:check   # all checks that CI runs
php artisan test    # PHP tests only
pnpm run test       # frontend tests only
```

Run `pnpm run build` before the browser tests, and stop the Vite dev server. See [Testing](docs/testing.md).

## CI/CD

| Workflow     | Runs on              | What it does                                                                                                 |
| ------------ | -------------------- | ------------------------------------------------------------------------------------------------------------ |
| `tests.yml`  | Each pull request    | Format, lint, types, PHPStan, PHP tests, frontend tests, browser tests, and coverage                         |
| `deploy.yml` | Each merge to `main` | Runs the tests again, builds, runs the migrations, deploys to Wasmer Edge, and waits for `/up` to return 200 |

A ruleset on `main` requires the `Tests` check, so a broken change cannot merge. The deploy job checks the new version on `/up`, which also checks the database, so a broken release fails in CI and not for a user. [Deployment](docs/deployment.md#why-the-pipeline-is-automated) explains each benefit.

## Troubleshooting

| Problem                                            | Fix                                                                      |
| -------------------------------------------------- | ------------------------------------------------------------------------ |
| `Unable to locate file in Vite manifest`           | Run `pnpm run build`, or start `composer run dev`.                       |
| Browser tests fail with a `:5173` module error     | Stop the Vite dev server, delete `public/hot`, and run `pnpm run build`. |
| `No application encryption key has been specified` | Run `php artisan key:generate`.                                          |
| A route function is missing in `@/routes`          | Run `php artisan wayfinder:generate`.                                    |
| `/up` returns 500                                  | The database does not answer. Check the `DB_*` values.                   |

To debug a problem, read `storage/logs/laravel.log` or run `php artisan pail`. In production, run `wasmer app logs mostlywhat/itera`. The full guide is in [Troubleshooting](docs/troubleshooting.md).

## Documentation

| Document                                   | Contents                                                                 |
| ------------------------------------------ | ------------------------------------------------------------------------ |
| [Architecture](docs/architecture.md)       | Layers, the path of one request, team scoping, design patterns           |
| [User stories](docs/stories/README.md)     | Each Jira story: criteria, features, how it works, tests, consequences   |
| [Data model](docs/data-model.md)           | Entity diagram and the rules that the schema keeps                       |
| [Testing](docs/testing.md)                 | Feature, unit, architecture, frontend, and browser tests, coverage       |
| [Development](docs/development.md)         | Local setup, Docker, admin login, commands, commit hooks, commit markers |
| [Deployment](docs/deployment.md)           | Wasmer Edge, CI/CD, secrets, database, email, logs, rollback             |
| [Troubleshooting](docs/troubleshooting.md) | How to debug, and fixes for setup, test, app, and deploy problems        |
