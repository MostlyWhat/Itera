# ITERA-11: Sprint history and capacity suggestions

> As a student, I want to see my past sprints and suggested story-point targets so that I can plan a more realistic amount of work.

- **Sprint:** 3
- **Requirements:** FR-9, FR-11, NFR-4
- **Pull request:** [#19](https://github.com/MostlyWhat/Itera/pull/19)
- **Status:** Done

## Acceptance criteria

- [x] The system must display past sprint goals, committed and completed story points, and retrospective notes.
    - Tests: `the history lists past sprints, newest first, with their goals and points`, `the history shows the retrospective notes of a reviewed sprint`, `the history leaves out the sprint of this week`
- [x] The system must keep previous sprint results unchanged even when the original tasks are edited.
    - Tests: `editing a task later does not change the history`, `deleting a task later does not change the history`, `later changes do not change the results of a reviewed sprint`
- [x] The system must suggest a story-point target based on previous completed sprints while allowing users to enter their own target.
    - Tests: `the history suggests a target from the reviewed sprints`, `planning a sprint shows the suggested target`, `an open sprint page shows the suggested target, and a past one does not`, `users can enter their own target instead of the suggestion`, `a team without reviewed sprints gets no suggestion`

## Implemented features

| Part         | Change                                                                                                                                                                                                                                                                          |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Query        | `TargetSuggestion::forTeam()` averages the completed points of the last 3 reviewed sprints of the team.                                                                                                                                                                         |
| Controller   | `SprintHistoryController` sends the past sprints and the suggestion to `sprints/History`.                                                                                                                                                                                       |
| Route        | `GET sprints/history` (`sprints.history`), before `sprints/{sprint}` so that "history" is not a sprint id.                                                                                                                                                                      |
| Sprint pages | `SprintController::index()` and `show()` send `suggestion`. The sprint page sends it only while the sprint is editable.                                                                                                                                                         |
| History page | A chart of the committed and completed points of the last 8 weeks, with the target as a line. A sentence with the average and the suggested target. A list of the past weeks: dates, goal, closing counts, points, percent, target, and a **Retrospective** section that opens. |
| Target hint  | `TargetHint` under the **Point target** field: "Suggested: 14 points, the average of your last reviewed sprint." **Use 14** fills the field.                                                                                                                                    |
| Navigation   | A **History** button on the Sprints page, and a **Sprints › History** breadcrumb.                                                                                                                                                                                               |
| Factory      | `SprintFactory::reviewed()` makes a completed sprint with its completed points.                                                                                                                                                                                                 |

## How it works

1. `SprintHistoryController` loads the team's sprints whose week has ended, with their commitments and retrospective, newest first.
2. Each row uses only saved values. `committedPoints` is the sum of `sprint_commitments.committed_points`, the copy from planning (ITERA-04). `completedPoints` is `sprints.completed_points`, which the review saves (ITERA-10). The closing counts come from `closing_status`.
3. A past sprint without a review shows **Needs review** and a link to its review, and no completed points.
4. `TargetSuggestion::forTeam()` takes the `completed_points` of up to 3 completed sprints, newest first, and calls `fromPoints()`. With no reviewed sprint, it returns null and the pages show no hint.
5. On the Sprints page and the sprint page, `TargetHint` shows the suggestion. **Use** sets the field value and moves the focus to it. The field stays a normal number input from 1 to 999, so the user can type their own target.
6. The chart is hidden from screen readers, because the list under it has every number. Its bars rise once on load (320 ms, ease-out). With reduced motion, they show at once.

## Tests

| File                                                 | What it checks                                                                                                                                                       |
| ---------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Sprints/SprintHistoryTest.php`        | The list and its order, this week left out, the notes, task edits and deletes, the suggestion on three pages, the user's own target, no reviews, guests, other teams |
| `tests/Feature/Sprints/SprintReviewTest.php`         | Results that stay the same after later changes (ITERA-10)                                                                                                            |
| `tests/Unit/Queries/TargetSuggestionTest.php`        | The average, rounding, the minimum of 1, and no suggestion without points                                                                                            |
| `resources/js/components/sprints/TargetHint.test.ts` | The text, one sprint against many, and **Use** fills the field and leaves it free                                                                                    |

Run them: `php artisan test --filter="SprintHistory|TargetSuggestion"` and `pnpm run test`

## Consequences

- **Decision:** the history reads only saved values. The copies from ITERA-04 and the review results from ITERA-10 make the first two criteria a rule of the data, not of the page.
- **Decision:** one suggestion method for the review and for planning. `for()` and `forTeam()` both end in `fromPoints()`, so the two pages always agree.
- **Decision:** a suggestion, not a default. The target field stays empty until the user selects **Use** or types a number.
- **Decision:** the chart is HTML and CSS, not a chart library. It has two series and a line, and it needs no JavaScript.
- **Harder:** a sprint without a review has no completed points, so it has no bar in the chart and does not count in the average. The **Needs review** link asks the user to review it.
