# ITERA-12: Use on computer and phone

> As a student, I want to use Itera on my computer and phone so that I can check and update my plans wherever I am.

- **Sprint:** 3
- **Requirements:** NFR-2, NFR-3
- **Pull request:** [#20](https://github.com/MostlyWhat/Itera/pull/20)
- **Status:** Done

## Acceptance criteria

- [x] The system must display the main planning features on desktop and mobile screens.
    - Tests: `a main page fits a phone screen`, `a main page fits a computer screen`, `a phone shows one board column at a time, and the column buttons switch it`, `a computer shows all three board columns side by side`, `a phone can move a task to the next column with the arrow button`, `a phone shows the five sections in a tab bar at the bottom`, `a phone child page has a back button to its parent`, `a phone opens a task in a bottom sheet`, `a phone opens a dialog as a bottom sheet and a computer keeps the dialog`, `a phone opens an action menu at the bottom of the screen`
- [x] The system must support keyboard navigation and clear labels for important inputs and controls.
    - Tests: `the main pages have no accessibility issues`, `the pages for guests have no accessibility issues`, `the first Tab stop skips to the main content`, `a user can sign in with the keyboard only`, `the keyboard moves a board card and the focus stays on the card`, `the icon buttons and inputs on the board and the sprint page have names`
- [x] The system must provide basic error handling and an application health check.
    - Tests: `a missing page shows the Itera error page with status 404`, `another team page shows the Itera error page with status 403`, `a server error shows the Itera error page with status 500`, `maintenance mode shows the Itera error page with status 503`, `an expired page goes back with a message`, `a request without a network shows a message and keeps the page`, `the health check fails when the database does not answer`

## Implemented features

| Part           | Change                                                                                                                                                                     |
| -------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Board          | On a phone, the three columns sit side by side and snap into place when you swipe. Column buttons above the board show the open column and move to a column.               |
| Board keyboard | After a move with an arrow button, the focus stays on the card in its new column. On a phone, the board also shows the new column.                                         |
| Touch          | The board arrow buttons grow to 40 px on a touch screen.                                                                                                                   |
| Skip link      | **Skip to main content** is the first Tab stop on each app page. It moves the focus to `<main>`.                                                                           |
| Labels         | The app header and the phone top bar are `<header>` landmarks. The phone avatar button has the name "Open your account and teams".                                         |
| Contrast       | The delete account box uses darker red text and the solid red button, so the text passes 4.5:1.                                                                            |
| Error page     | `ErrorPage` shows 403, 404, 429, 500, and 503 in production, with the app style and a link to the dashboard or the home page. 429 and 5xx also show **Try again**.         |
| Expired page   | A 419 (old CSRF token) goes back to the page with the message "The page expired. Try again."                                                                               |
| Network error  | A request that cannot reach the server shows "Itera could not reach the server. Check your connection, then try again." The page and the form values stay.                 |
| Health check   | `/up` also runs `select 1` on the database. It returns 500 when the database does not answer.                                                                              |
| Phone top bar  | An iOS-style bar: a back button on child pages, the page title after the large title scrolls away, and the avatar. The computer header stays the same.                     |
| Tab bar        | On a phone, a tab bar at the bottom holds the five sections: This week, Projects, Priority, Sprints, Guide. It replaces the side menu.                                     |
| Account sheet  | The phone avatar opens a bottom sheet with the teams, **New team**, Settings, the project links, and **Log out**.                                                          |
| Bottom sheets  | On a phone, every dialog, the task panel, and the project list open as bottom sheets with a grabber. Drag down or tap outside to close.                                    |
| Action sheets  | On a phone, the action menus, the select lists, and the date picker open at the bottom of the screen with a dim background.                                                |
| Phone layouts  | Task rows put the date and the points under the title. The review banner, the review numbers, the project facts, and the settings links fit a 375 px screen.               |
| Settings       | On a phone: a large title with the page name, a segmented control that scrolls sideways, and each block in an inset card. The account sheet lists the five settings pages. |
| Sign-in pages  | On a phone: no week lines, 48 px inputs and buttons with round corners, and 16 px input text, so iOS does not zoom.                                                        |
| Home page      | On a phone: a sticky translucent header, full-width buttons, the week steps in one card, and less empty space between sections.                                            |
| App feel       | On a phone: no scrollbars, no tap flash, no page bounce, a theme color for the browser bar, and the home screen app tags.                                                  |
| Browser tests  | Pest browser tests with Playwright: `tests/Browser`, 38 tests.                                                                                                             |

## How it works

1. **Phone board.** Below the `md` breakpoint, the board is a flex row with `overflow-x-auto` and `snap-x snap-mandatory`. Each column is 85 % of the screen, so the next column shows at the edge. At `md` and up, the same element is a three-column grid.
2. **Column buttons.** A scroll handler divides `scrollLeft` by the distance between two columns to find the open column. A button calls `scrollTo()` with smooth scrolling, or instant scrolling under reduced motion.
3. **Focus after a move.** A card moves to another `{#each}` block, so Svelte makes a new element. `step()` waits for `tick()`, finds the card in the new column with `data-card`, and focuses its arrow button.
4. **Error page.** `Inertia::handleExceptionsUsing()` in `bootstrap/app.php` renders `ErrorPage` with the shared data, so the page knows the user and the team. JSON requests keep JSON errors. Local and testing keep the detailed Laravel page.
5. **Expired page.** The same handler flashes a `toast` and returns `back(303)`. The flash toast code shows it.
6. **Network error.** `initializeRequestErrors()` in `lib/request-errors.ts` listens to the Inertia `networkError` event, stops the default error, and shows a toast.
7. **Health check.** Laravel sends `DiagnosingHealth` on each `/up` request. `App\Listeners\CheckDatabaseHealth` handles it. Laravel finds the listener by event discovery. An exception in the listener makes `/up` return 500, so the deploy wait script stops on a broken database.
8. **Tab bar.** `AppTabBar` reads the five sections from `lib/main-nav.ts`, the same list as the computer header. `isInSection()` marks a tab on its child pages, so Sprints stays marked on a sprint review. The bar is translucent and adds `env(safe-area-inset-bottom)`, so it sits above the iPhone home indicator. Under `prefers-reduced-transparency`, the bar is solid.
9. **Top bar.** `AppMobileBar` takes the parent page from the breadcrumbs for the back button. An `IntersectionObserver` on the page `h1` shows the small title only after the large title leaves the screen. A project page gets no back button, because **All projects** opens the project list.
10. **Bottom sheets.** `ui/dialog` picks vaul (`vaul-svelte`) below 768 px and the bits-ui dialog above it. The title, description, close, and trigger parts are the same bits-ui parts in both forms, so no page code changes. `AdaptiveSheet` does the same for the side panels.
11. **Action sheets.** bits-ui puts each menu in a `[data-bits-floating-content-wrapper]` element with a computed position. Below 768 px, CSS in `app.css` fixes that wrapper to the bottom of the screen. The menu items get a 44 px row, the HIG minimum touch target.

## Tests

| File                                               | What it checks                                                                                    |
| -------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `tests/Browser/ResponsiveTest.php`                 | 8 main pages at phone and computer size, the phone board, the column buttons, a move on a phone   |
| `tests/Browser/AccessibilityTest.php`              | axe on 16 pages, the skip link, a keyboard sign-in, a keyboard card move, names for controls      |
| `tests/Browser/ErrorHandlingTest.php`              | The error page in a browser, the network message, `/up`                                           |
| `tests/Browser/MobileNavigationTest.php`           | The tab bar, the back button, the account sheet, the bottom sheets, the action menu, and settings |
| `resources/js/lib/main-nav.test.ts`                | The five sections and the current-tab rule                                                        |
| `tests/Feature/Errors/ErrorPageTest.php`           | 403, 404, 500, 503, 419, JSON errors, and the detailed page in local                              |
| `tests/Feature/Errors/HealthCheckTest.php`         | `/up` with a working and a broken database                                                        |
| `tests/Unit/Listeners/CheckDatabaseHealthTest.php` | The listener alone                                                                                |
| `tests/Unit/ArchitectureTest.php`                  | Listeners have `handle()` and do not use `App\Http`                                               |
| `resources/js/pages/ErrorPage.test.ts`             | The text of each status, **Try again**, and the link for a signed-in user                         |
| `resources/js/lib/request-errors.test.ts`          | The network error message                                                                         |

Run them: `pnpm run build`, then `php artisan test --testsuite=Browser` and `php artisan test --filter="ErrorPage|HealthCheck|CheckDatabaseHealth"`, and `pnpm run test`

## Consequences

- **Decision:** swipe columns on a phone, not stacked columns or tabs. The board keeps its shape, and the next column shows at the edge of the screen.
- **Decision:** `/up` checks the database. A deploy with a broken database now fails the wait script, not the first user.
- **Decision:** browser tests run in the normal test command and in CI. The axe check runs at all levels, so a new issue at any level fails the build.
- **Decision:** the detailed Laravel error page stays in local and testing, so developers still see the stack trace.
- **Decision:** on a phone, Itera follows the iOS app pattern from Apple's HIG: a tab bar at the bottom, a top bar with a back button, and bottom sheets in place of dialogs and side panels. The thumb reaches each control.
- **Decision:** the dialog component picks the sheet form, so each existing and new dialog becomes a sheet on a phone with no page change.
- **Harder:** the action sheet CSS depends on the `data-bits-floating-content-wrapper` attribute of bits-ui. A bits-ui update can change it. The browser test `a phone opens an action menu at the bottom of the screen` fails if it changes.
- **Harder:** a running Vite dev server writes `public/hot`, and the browser tests then load the dev files. Stop the dev server before you run the browser tests.
- **Harder:** the browser tests need the built assets and Chromium. Run `pnpm run build` before the tests, and install Chromium one time.
- **Harder:** the test run needs 512 MB of PHP memory, because the browser tests serve the assets in the same process.
