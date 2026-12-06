# Troubleshooting

This guide lists common problems in setup, tests, the running app, and the deployment. Each entry gives the symptom, the cause, and the fix. To find a new problem, start with [How to debug a problem](#how-to-debug-a-problem).

## How to debug a problem

1. **Read the error page.** In local and testing, Laravel shows the full error page with the stack trace. In production, Itera shows its own error page with the status code only ([ITERA-12](stories/itera-12.md)).
2. **Read the log.** Locally, open `storage/logs/laravel.log`, or run `php artisan pail` to follow the log live. In production, run `wasmer app logs mostlywhat/itera --watch`.
3. **Check the health of the app.** Open `/up`. It returns 200 when the app and the database work, and 500 when the database does not answer.
4. **Check the browser.** Open the developer tools. The **Console** tab shows JavaScript errors. The **Network** tab shows each Inertia request, its status, and its props.
5. **Find the failing test.** Run `php artisan test --filter=<name>` for one PHP test, or `pnpm run test` for the frontend tests. A failed browser test saves a screenshot in `tests/Browser/Screenshots`.
6. **Write a test for the bug.** Add a test that fails, fix the code, and make sure that the test passes. The test stops the bug from coming back.

## Setup

| Symptom                                                         | Cause                                                                  | Fix                                                                                                                     |
| --------------------------------------------------------------- | ---------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `composer setup` stops with a PHP version error                 | Itera needs PHP 8.4 or later. Production uses PHP 8.5.                 | Install PHP 8.5, or use [Laravel Herd](https://herd.laravel.com) or [Docker](development.md#docker).                    |
| `could not find driver` or a missing extension error            | A PHP extension is not on.                                             | Turn on `pdo_sqlite`, `mbstring`, `intl`, `bcmath`, and `zip` in `php.ini`.                                             |
| `No application encryption key has been specified`              | `.env` has no `APP_KEY`.                                               | Run `php artisan key:generate`.                                                                                         |
| `Database file at path [...database.sqlite] does not exist`     | The local SQLite file is missing.                                      | Make an empty `database/database.sqlite` file, then run `php artisan migrate`.                                          |
| `Unable to locate file in Vite manifest`                        | The frontend is not built, and no dev server runs.                     | Run `pnpm run build`, or start `composer run dev`.                                                                      |
| The page is blank, and the console shows a failed module import | The dev server stopped, but `public/hot` still points to it.           | Start `composer run dev` again, or delete `public/hot`.                                                                 |
| A TypeScript error names a route function in `@/routes`         | Wayfinder did not generate the route functions after a route change.   | Run `php artisan wayfinder:generate`, or restart `composer run dev`.                                                    |
| The commit does not format the files                            | `.npmrc` sets `ignore-scripts=true`, so `pnpm install` skips the hook. | Run `pnpm exec vp config --hooks --no-agent` one time in the clone.                                                     |
| The local admin login fails                                     | The seeder did not run, or `APP_ENV` is not `local`.                   | Set `APP_ENV=local`, then run `php artisan db:seed`. The login is in [Development](development.md#local-admin-account). |
| A registration email does not arrive locally                    | Local email uses the `log` mailer.                                     | Read the email in `storage/logs/laravel.log`. Local accounts are verified at registration.                              |
| A change in `.env` does nothing                                 | The configuration is cached.                                           | Run `php artisan optimize:clear`.                                                                                       |

## Tests

| Symptom                                                                                            | Cause                                                                                                 | Fix                                                                                                                |
| -------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| Browser tests fail with `Failed to fetch dynamically imported module` and a `:5173` URL            | The Vite dev server runs, so `public/hot` exists. The browser tests then load the dev files.          | Stop `composer run dev`, delete `public/hot` if it stays, run `pnpm run build`, and run the tests again.           |
| axe reports `Document should have one main landmark` and `Page should contain a level-one heading` | axe checked the page before Svelte rendered it. This is the same dev server problem, or a slow build. | Do the fix above. The axe tests wait for `main` and `h1` with the `rendered()` helper in `tests/Pest.php`.         |
| `Executable doesn't exist` for Chromium                                                            | Playwright has no browser.                                                                            | Run `pnpm exec playwright install chromium`.                                                                       |
| `Allowed memory size ... exhausted` in the browser tests                                           | The browser tests serve the assets in the PHP process.                                                | Keep `memory_limit` at `512M` in `phpunit.xml`. Do not lower it.                                                   |
| PHPStan stops with a memory error                                                                  | The default PHP memory limit is too low for the analysis.                                             | Run `vendor/bin/phpstan analyse --memory-limit=1G`.                                                                |
| A feature test gets 403 for a record that exists                                                   | The record belongs to another team than the acting user.                                              | Make the record for the user's current team. Policies return 403 for a record of another team.                     |
| A test passes locally and fails in CI                                                              | CI runs on Linux, with a slower machine and a new database.                                           | Do not depend on timing or on the Tab order of the page. Wait for text or for an element, as the browser tests do. |
| `composer ci:check` passes, but the CI coverage step fails                                         | CI also runs `php artisan test --coverage --min=95`.                                                  | Add tests for the new code. Run the same command locally with PCOV or Xdebug to see the coverage of each file.     |

## The running app

| Symptom                                         | Cause                                                          | Fix                                                                                        |
| ----------------------------------------------- | -------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| The message "The page expired. Try again."      | The session expired, so the CSRF token is old (status 419).    | Send the form again. Itera goes back to the same page.                                     |
| The message "Itera could not reach the server." | The browser has no network, or the server does not answer.     | Check the connection, then try again. The form keeps its values.                           |
| The error page shows 403                        | The URL belongs to a team that the user is not a member of.    | Switch to a team of the user, or ask the team owner for an invitation.                     |
| `/up` returns 500                               | The database does not answer.                                  | Check the database server and the `DB_*` values. In production, check the Wasmer database. |
| A weekly task does not show in the new week     | The weekly copy is made on the first app request of that week. | Open any app page. `CreateDueWeeklyTasks` makes the copies for the week.                   |

## Deployment

| Symptom                                               | Cause                                                                                       | Fix                                                                                                                  |
| ----------------------------------------------------- | ------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| The `Deploy to Wasmer Edge` job does not start        | The tests failed, or the commit message has `[skip deploy]` or `[skip ci]`.                 | Fix the tests, or remove the marker. See [commit markers](development.md#commit-markers).                            |
| The job fails at the Wasmer login                     | The `WASMER_TOKEN` secret is missing or expired.                                            | Make a new token and save it in the GitHub secrets. See [GitHub secrets](deployment.md#github-secrets).              |
| The job fails at `migrate.sh`                         | GitHub Actions cannot reach the database, or a migration has an error.                      | Read the job log. Check that the database accepts connections from GitHub Actions. Test the migration locally first. |
| `wait-for-deploy.sh` stops with a timeout             | The new version does not return 200 on `/up`.                                               | Run `wasmer app logs mostlywhat/itera`. Fix the error, or [roll back](deployment.md#rollback).                       |
| The live app shows a 500 error page after a deploy    | A runtime error, for example a missing secret such as `APP_KEY`.                            | Read the Wasmer logs. Add the secret with `wasmer app secret create`, then redeploy.                                 |
| Email does not arrive in production                   | `MAIL_PASSWORD` or `MAIL_FROM_ADDRESS` is missing, or the domain is not verified in Resend. | Set both secrets and verify the domain. See [Email](deployment.md#email).                                            |
| `wasmer run` fails on Windows with `ProcessCputimeId` | The PHP runtime does not support Windows.                                                   | Test the package on Linux, in WSL, or in Docker.                                                                     |

To undo a bad release, activate the previous version. A rollback does not undo migrations. See [Rollback](deployment.md#rollback).
