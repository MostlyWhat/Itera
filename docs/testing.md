# Testing

Itera has three test levels. Each [user story](stories/README.md) lists the tests that prove its acceptance criteria.

| Level    | Tool                      | Folder                      | What it checks                                                          |
| -------- | ------------------------- | --------------------------- | ----------------------------------------------------------------------- |
| Feature  | Pest                      | `tests/Feature`             | One HTTP request: the response, the Inertia props, the database, access |
| Unit     | Pest                      | `tests/Unit`                | One class alone, with no database                                       |
| Frontend | Vitest (`vp test`), jsdom | `resources/js/**/*.test.ts` | Helpers and Svelte components                                           |

## Commands

| Command                                  | What it does                                              |
| ---------------------------------------- | --------------------------------------------------------- |
| `php artisan test --compact`             | Runs all PHP tests                                        |
| `php artisan test --testsuite=Unit`      | Runs only the PHP unit tests                              |
| `php artisan test --filter=SprintReview` | Runs the PHP tests whose name matches                     |
| `pnpm run test`                          | Runs the frontend tests one time                          |
| `pnpm run test:watch`                    | Runs the frontend tests again after each change           |
| `composer test`                          | Runs Pint (check), PHPStan, and the PHP tests             |
| `composer ci:check`                      | Runs all the checks that CI runs, frontend tests included |

## Run the tests in Docker

Use this method when PHP, Composer, Node.js, or pnpm is not on your computer. You need [Docker](https://docs.docker.com/get-docker/) only. The `Dockerfile` installs PHP 8.5 and Composer with [php.new](https://php.new), Node.js 24, and pnpm. It then runs the same setup as `composer setup`.

1. Open a terminal in the project folder.
2. Build the image:

    ```bash
    docker build -t itera-dev .
    ```

3. Run the PHP tests in a new container:

    ```bash
    docker run --rm itera-dev php artisan test
    ```

4. Run the frontend tests:

    ```bash
    docker run --rm itera-dev pnpm run test
    ```

5. Run all the checks that CI runs:

    ```bash
    docker run --rm itera-dev composer ci:check
    ```

Each command starts a new container from the image and removes it at the end (`--rm`). Put any other command after the image name in the same way, for example `docker run --rm itera-dev php artisan test --filter=SprintReview`.

The image copies the project at build time. After a code change, build the image again before you run the tests. `.dockerignore` keeps out `.env`, `vendor`, `node_modules`, and local databases, so the tests never use your local secrets or data.

To open the app in the same image, see [Development](development.md#docker).

## Feature tests

- `tests/Pest.php` gives each feature test `RefreshDatabase`. Each test starts with an empty in-memory SQLite database.
- Factories make the records. Use the factory states, for example `Task::factory()->done()`, where they exist.
- Freeze the time for any rule that uses today: `$this->travelTo(CarbonImmutable::parse('2026-11-23 10:00'))`. 23 November 2026 is a Monday.
- Check the page props with `assertInertia(fn (Assert $page) => ...)`.
- Every resource has a test for another team. The response must be 403.

## Unit tests

- Unit tests start the Laravel app for helpers such as `today()` and the model casts, but they do not use the database.
- Make models in memory: `(new Task)->forceFill([...])->setRelation('project', $project)`. Do not call `save()`.
- Put pure logic in a method that a unit test can call. `TargetSuggestion::fromPoints()` is an example.

### Architecture tests

`tests/Unit/ArchitectureTest.php` uses Pest `arch()` to check the rules in [Architecture](architecture.md):

- No debug calls (`dd`, `dump`, `ray`, `var_dump`) stay in the code.
- Each class in `App\Priority` implements `TaskOrder`.
- Each class in `App\Actions` has `handle()`, except the Fortify actions and `CreateWeeklyTasks`.
- Controllers, form requests, models, and policies extend the correct base class or use the correct suffix.
- Actions, queries, sorting, models, and enums do not use `App\Http`.

## Frontend tests

The setup follows the [Svelte testing docs](https://svelte.dev/docs/svelte/testing):

- `vp test` runs Vitest. Vite+ includes Vitest, so tests import from `vite-plus/test`, not from `vitest`.
- `vite.config.ts` sets `test.environment: 'jsdom'`, so components render into a page.
- `resolve.conditions: ['browser']` loads the browser build of Svelte. Only Vitest sets `VITEST`, so the app build does not change.
- `resources/js/tests/setup.ts` removes the rendered components and clears the browser storage after each test.

Write a test next to the file that it tests, for example `lib/dates.ts` and `lib/dates.test.ts`.

| Kind of code             | How to test it                                                                                                      |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------- |
| A plain function         | Import it and call it.                                                                                              |
| A module that uses runes | Name the test `*.svelte.test.ts`. Run code with `$effect` inside `$effect.root`, then call `flushSync()`.           |
| A component              | `render(Component, { props: { ... } })` from `@testing-library/svelte`, then find elements with `screen.getByRole`. |
| A click or a key press   | `const user = userEvent.setup()`, then `await user.click(...)`.                                                     |

Always put the props under `props`. A prop with the name of a Svelte mount option, such as `target`, fails otherwise.

## Coverage

The Tests workflow installs PCOV and runs `php artisan test --coverage --min=95 --compact` after the other checks. The output shows the coverage of each file in `app/`. The job fails when the total coverage is below 95 %. The first measurement was 97.3 %.

When new code has no tests, the coverage drops. Add the tests. Lower the minimum only after a team decision.

Most local PHP setups have no coverage driver, so `composer ci:check` does not measure coverage. To measure it on your computer, install PCOV or Xdebug, then run `php artisan test --coverage`.
