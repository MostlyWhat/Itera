# ITERA-12: Use on computer and phone

> As a student, I want to use Itera on my computer and phone so that I can check and update my plans wherever I am.

- **Sprint:** 3
- **Requirements:** NFR-2, NFR-3
- **Pull request:** [#20](https://github.com/MostlyWhat/Itera/pull/20)
- **Status:** Done

## Acceptance criteria

- [x] The system must display the main planning features on desktop and mobile screens.
    - Tests: `a main page fits a phone screen`, `a main page fits a computer screen`, `a phone shows one board column at a time, and the column buttons switch it`, `a computer shows all three board columns side by side`, `a phone can move a task to the next column with the arrow button`
- [x] The system must support keyboard navigation and clear labels for important inputs and controls.
    - Tests: `the main pages have no accessibility issues`, `the pages for guests have no accessibility issues`, `the first Tab stop skips to the main content`, `a user can sign in with the keyboard only`, `the keyboard moves a board card and the focus stays on the card`, `the icon buttons and inputs on the board and the sprint page have names`
- [x] The system must provide basic error handling and an application health check.
    - Tests: `a missing page shows the Itera error page with status 404`, `another team page shows the Itera error page with status 403`, `a server error shows the Itera error page with status 500`, `maintenance mode shows the Itera error page with status 503`, `an expired page goes back with a message`, `a request without a network shows a message and keeps the page`, `the health check fails when the database does not answer`

## Implemented features

| Part           | Change                                                                                                                                                             |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Board          | On a phone, the three columns sit side by side and snap into place when you swipe. Column buttons above the board show the open column and move to a column.       |
| Board keyboard | After a move with an arrow button, the focus stays on the card in its new column. On a phone, the board also shows the new column.                                 |
| Touch          | The board arrow buttons grow to 40 px on a touch screen.                                                                                                           |
| Skip link      | **Skip to main content** is the first Tab stop on each app page. It moves the focus to `<main>`.                                                                   |
| Labels         | The phone menu button has the name "Open the navigation menu". The app header is a `<header>` landmark.                                                            |
| Contrast       | The delete account box uses darker red text and the solid red button, so the text passes 4.5:1.                                                                    |
| Error page     | `ErrorPage` shows 403, 404, 429, 500, and 503 in production, with the app style and a link to the dashboard or the home page. 429 and 5xx also show **Try again**. |
| Expired page   | A 419 (old CSRF token) goes back to the page with the message "The page expired. Try again."                                                                       |
| Network error  | A request that cannot reach the server shows "Itera could not reach the server. Check your connection, then try again." The page and the form values stay.         |
| Health check   | `/up` also runs `select 1` on the database. It returns 500 when the database does not answer.                                                                      |
| Browser tests  | Pest browser tests with Playwright: `tests/Browser`, 29 tests.                                                                                                     |

## How it works

1. **Phone board.** Below the `md` breakpoint, the board is a flex row with `overflow-x-auto` and `snap-x snap-mandatory`. Each column is 85 % of the screen, so the next column shows at the edge. At `md` and up, the same element is a three-column grid.
2. **Column buttons.** A scroll handler divides `scrollLeft` by the distance between two columns to find the open column. A button calls `scrollTo()` with smooth scrolling, or instant scrolling under reduced motion.
3. **Focus after a move.** A card moves to another `{#each}` block, so Svelte makes a new element. `step()` waits for `tick()`, finds the card in the new column with `data-card`, and focuses its arrow button.
4. **Error page.** `Inertia::handleExceptionsUsing()` in `bootstrap/app.php` renders `ErrorPage` with the shared data, so the page knows the user and the team. JSON requests keep JSON errors. Local and testing keep the detailed Laravel page.
5. **Expired page.** The same handler flashes a `toast` and returns `back(303)`. The flash toast code shows it.
6. **Network error.** `initializeRequestErrors()` in `lib/request-errors.ts` listens to the Inertia `networkError` event, stops the default error, and shows a toast.
7. **Health check.** Laravel sends `DiagnosingHealth` on each `/up` request. `App\Listeners\CheckDatabaseHealth` handles it. Laravel finds the listener by event discovery. An exception in the listener makes `/up` return 500, so the deploy wait script stops on a broken database.

## Tests

| File                                               | What it checks                                                                                  |
| -------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| `tests/Browser/ResponsiveTest.php`                 | 8 main pages at phone and computer size, the phone board, the column buttons, a move on a phone |
| `tests/Browser/AccessibilityTest.php`              | axe on 16 pages, the skip link, a keyboard sign-in, a keyboard card move, names for controls    |
| `tests/Browser/ErrorHandlingTest.php`              | The error page in a browser, the network message, `/up`                                         |
| `tests/Feature/Errors/ErrorPageTest.php`           | 403, 404, 500, 503, 419, JSON errors, and the detailed page in local                            |
| `tests/Feature/Errors/HealthCheckTest.php`         | `/up` with a working and a broken database                                                      |
| `tests/Unit/Listeners/CheckDatabaseHealthTest.php` | The listener alone                                                                              |
| `tests/Unit/ArchitectureTest.php`                  | Listeners have `handle()` and do not use `App\Http`                                             |
| `resources/js/pages/ErrorPage.test.ts`             | The text of each status, **Try again**, and the link for a signed-in user                       |
| `resources/js/lib/request-errors.test.ts`          | The network error message                                                                       |

Run them: `pnpm run build`, then `php artisan test --testsuite=Browser` and `php artisan test --filter="ErrorPage|HealthCheck|CheckDatabaseHealth"`, and `pnpm run test`

## Consequences

- **Decision:** swipe columns on a phone, not stacked columns or tabs. The board keeps its shape, and the next column shows at the edge of the screen.
- **Decision:** `/up` checks the database. A deploy with a broken database now fails the wait script, not the first user.
- **Decision:** browser tests run in the normal test command and in CI. The axe check runs at all levels, so a new issue at any level fails the build.
- **Decision:** the detailed Laravel error page stays in local and testing, so developers still see the stack trace.
- **Harder:** the browser tests need the built assets and Chromium. Run `pnpm run build` before the tests, and install Chromium one time.
- **Harder:** the test run needs 512 MB of PHP memory, because the browser tests serve the assets in the same process.
