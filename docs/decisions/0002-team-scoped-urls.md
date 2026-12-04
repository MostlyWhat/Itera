# 0002. Team-scoped URLs and policies

- Status: Accepted
- Story: ITERA-02

## Context

A user has a personal team and can join other teams. Areas and sprints belong to a team. Projects, tasks, and subtasks belong to a team through their area. A user must never see or change the data of a team that they are not a member of.

## Decision

- Put every app route under a `{current_team}` prefix with the team slug, for example `/study-group/sprints`.
- `EnsureTeamMembership` runs on the whole group. It returns 403 when the user is not a member, and it makes the team in the URL the current team.
- `SetTeamUrlDefaults` fills in the slug, so `route()` calls and Wayfinder routes do not need it.
- Each model has a policy that checks that the record belongs to a team of the user.
- A record of another team gives 403, not 404.

## Consequences

- Two browser tabs can show two teams at the same time, because the team is in the URL.
- A copied link opens the same team for another member.
- Every new route must go inside the team group, and every new model needs a policy. The feature tests check 403 for another team on each resource.
- The slug is visible in the URL. `App\Rules\TeamName` blocks names that match an app route, such as `dashboard`.
