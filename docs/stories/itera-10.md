# ITERA-10: Sprint review and unfinished work

> As a student, I want to review my week and decide what to do with unfinished tasks so that I can improve how I plan the next sprint.

- **Sprint:** 2
- **Requirements:** FR-8, FR-9
- **Pull request:** [#15](https://github.com/MostlyWhat/Itera/pull/15)
- **Status:** Done

## Acceptance criteria

- [x] The system must remind users to review their sprint after Sunday without stopping them from starting the next sprint.
    - Tests: `the dashboard reminds the user to review a past sprint`, `there is no reminder while the sprint week runs`, `the reminder does not stop the user from starting the next sprint`
- [x] The system must show committed and completed story points and allow users to write a retrospective.
    - Tests: `the review page shows the committed and completed points`, `a review saves the retrospective and the results of the week`, `users can edit the notes after the review without changing the results`
- [x] The system must allow unfinished tasks to return to the backlog or be planned again without changing the previous sprint's results.
    - Tests: `a task planned again goes into the next sprint`, `a task sent back to the backlog is free to plan`, `later changes do not change the results of a reviewed sprint`, `a sprint can be reviewed only once`

## Implemented features

| Part        | Change                                                                                                                                                                                                    |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Database    | New `retrospectives` table (sprint_id unique, went_well, blockers, improve_next). `sprints.completed_points`, `sprints.review_completed_at`, and `sprint_commitments.closing_status` exist from ITERA-04. |
| Enum        | `ClosingStatus`: `done`, `carried_over` (**Planned again**), `dropped` (**Back to backlog**).                                                                                                             |
| Model       | `Sprint::needsReview()` and the `awaitingReview` scope: open, and the week has ended. `Sprint::retrospective()`.                                                                                          |
| Action      | `CompleteSprintReview::handle()` saves the review in one transaction. `edit()` changes only the notes and the next target.                                                                                |
| Query       | `TargetSuggestion` averages the completed points of the last 3 reviewed sprints.                                                                                                                          |
| Request     | `ReviewSprintRequest`: the three answers (up to 2000 characters), `next_target` (1 to 999), and a decision for each unfinished task.                                                                      |
| Policy      | `SprintPolicy::review()`: a member, and the sprint needs a review. `SprintPolicy::editReview()`: a member, and the sprint is completed.                                                                   |
| Routes      | `GET`, `POST`, and `PATCH sprints/{sprint}/review`.                                                                                                                                                       |
| Review page | The points, a choice for each unfinished task (with **Plan all again** and **All to backlog**), the next sprint target, the done tasks, and three questions.                                              |
| Reminder    | `ReviewReminder` on **This week** and **Sprints**, with **Review now** and **Remind me later**.                                                                                                           |
| Sprint page | **Review sprint** in the header after the week ends, and **Edit review** after the review. A reviewed sprint shows a closing tag on each task and the retrospective.                                      |

## How it works

1. From the day after the sprint week, `Sprint::needsReview()` is true. The dashboard asks for the oldest sprint in `awaitingReview` and shows the reminder. **Remind me later** hides it for the browser session (`sessionStorage`). The Sprints page stays open for planning.
2. The review page shows the committed points from the commitments, and the completed points from the tasks that are done.
3. `CompleteSprintReview::handle()` closes each commitment: a done task is **Done**, a deleted task is **Back to backlog**, and every other task follows the user's choice.
4. **Planned again** makes a new commitment in the first current or upcoming sprint, with the current title and points. With no such sprint, the action makes one for the current week. A task that is already in a current or upcoming sprint stays there.
5. **Back to backlog** does not change the task. Only current and upcoming sprints hold tasks, so the task is free to plan.
6. The action saves the retrospective, `completed_points`, `review_completed_at`, and the status **Completed**. It can also set the target of the next sprint.
7. `TargetSuggestion::for()` takes the completed points of this sprint and of up to 2 earlier reviewed sprints. `fromPoints()` returns the rounded average, at least 1, or null when all points are 0.
8. After the review, the sprint shows the saved values, not the live tasks. **Edit review** changes only the answers and the next target.

## Tests

| File                                                     | What it checks                                                                                                                                                           |
| -------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `tests/Feature/Sprints/SprintReviewTest.php`             | The reminder, the points, the saved review, plan again, back to backlog, fixed results, one review only, edits, the suggestion, the next target, validation, other teams |
| `tests/Unit/Queries/TargetSuggestionTest.php`            | The average, rounding, the minimum of 1, and no suggestion without points                                                                                                |
| `tests/Unit/Models/ModelLogicTest.php`                   | `needsReview()` for open, completed, and current sprints                                                                                                                 |
| `tests/Unit/Enums/EnumTest.php`                          | The closing status labels                                                                                                                                                |
| `resources/js/components/sprints/ReviewReminder.test.ts` | The link, the count of waiting sprints, **Remind me later**, and the session memory                                                                                      |

Run them: `php artisan test --filter="SprintReview|TargetSuggestion"` and `pnpm run test`

## Consequences

- **Decision:** the review saves the results on the commitments and the sprint. With the copies from ITERA-04, a past sprint always shows the same points, titles, and closing tags.
- **Decision:** "Plan again" makes a new commitment. It does not move the old one, so the old sprint keeps its record.
- **Decision:** a reminder, not a gate. The user can plan the next sprint before the review, as the first criterion asks.
- **Decision:** the suggestion uses saved `completed_points`, so it does not change when a task changes later. ITERA-11 builds the history on these values.
- **Harder:** a sprint gets one review. After that, only the notes and the next target can change.
