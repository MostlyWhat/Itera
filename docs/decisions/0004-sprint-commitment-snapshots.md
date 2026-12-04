# 0004. Sprint commitments keep a snapshot

- Status: Accepted
- Story: ITERA-04 (sprint planning), ITERA-10 (sprint review)

## Context

A sprint is one week of planned tasks. After the week, the review shows the committed and the completed story points. ITERA-10 says that later changes must not change the results of a past sprint.

A task can change after its sprint: the user can rename it, change its points, plan it again in the next sprint, or delete it. If a sprint only links to its tasks, all of these changes also change the old sprint.

## Decision

`sprint_commitments` joins a sprint and a task, and keeps a copy of the task at the time of planning.

- `task_title` and `committed_points` are copies. The sprint shows the copies, not the live task.
- `task_id` is nullable with `nullOnDelete`. A deleted task leaves its commitment in the sprint.
- The review sets `closing_status` on each commitment: `done`, `carried_over`, or `dropped`.
- The review saves `sprints.completed_points` and `sprints.review_completed_at`.
- "Plan again" makes a new commitment in the next sprint. It does not move the old one.

## Consequences

- A past sprint always shows the same points, titles, and closing tags.
- The velocity for the next target (`TargetSuggestion`) uses the saved `completed_points`.
- A title is in two places. A sprint shows the title from the day the task went into it, also after a rename.
- "Plan again" copies the current title and points into the new commitment.
- `SprintReviewTest` checks that a rename, new points, a new status, and a deleted task do not change a reviewed sprint.
