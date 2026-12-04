# Data model

The tables come from `database/migrations`. Production uses PostgreSQL, and local development and the tests use SQLite. The diagram leaves out the Laravel tables for sessions, cache, jobs, and passkeys.

```mermaid
erDiagram
    users ||--o{ team_members : "is in"
    teams ||--o{ team_members : has
    teams ||--o{ team_invitations : sends
    users ||--o| teams : "current team"
    teams ||--o{ areas : has
    areas ||--o{ projects : has
    projects ||--o{ tasks : has
    projects ||--o{ recurrence_templates : has
    recurrence_templates |o--o{ tasks : makes
    tasks ||--o{ subtasks : has
    teams ||--o{ sprints : has
    sprints ||--o{ sprint_commitments : has
    tasks |o--o{ sprint_commitments : "is in"
    sprints ||--o| retrospectives : has

    users {
        bigint id
        string email
        tinyint week_start "0 Sunday to 6 Saturday"
        string sorting_mode "stack, deadline, balanced"
        bigint current_team_id "nullable"
    }
    teams {
        bigint id
        string name
        string slug "unique, in every URL"
        bool is_personal
        timestamp deleted_at "soft delete"
    }
    team_members {
        bigint team_id
        bigint user_id
        string role "owner, admin, member"
    }
    areas {
        bigint id
        bigint team_id
        string name
        int position "priority stack"
        timestamp archived_at "nullable"
    }
    projects {
        bigint id
        bigint area_id
        string name
        text description
        int position "priority inside the area"
        timestamp archived_at "nullable"
    }
    tasks {
        bigint id
        bigint project_id
        bigint recurrence_template_id "nullable"
        date recurrence_date "nullable"
        string title
        string status "todo, in_progress, done"
        tinyint story_points "1, 2, 3, 5, 8, 13, 21"
        date due_date "nullable"
        timestamp completed_at "nullable"
    }
    subtasks {
        bigint id
        bigint task_id
        string title
        bool completed
        int position
    }
    recurrence_templates {
        bigint id
        bigint project_id
        string title
        tinyint weekday
        tinyint story_points
    }
    sprints {
        bigint id
        bigint team_id
        date week_start "unique per team"
        date week_end
        string goal
        smallint target_points
        string status "open, completed"
        smallint completed_points "saved by the review"
        timestamp review_completed_at
    }
    sprint_commitments {
        bigint id
        bigint sprint_id
        bigint task_id "nullable, null when the task is deleted"
        string task_title "copy at planning time"
        tinyint committed_points "copy at planning time"
        string closing_status "done, carried_over, dropped"
    }
    retrospectives {
        bigint id
        bigint sprint_id "unique"
        text went_well
        text blockers
        text improve_next
    }
```

## Rules in the schema

| Rule                                                         | How the schema keeps it                                           |
| ------------------------------------------------------------ | ----------------------------------------------------------------- |
| A team has one sprint for each week                          | Unique index on `sprints (team_id, week_start)`                   |
| A task is in a sprint one time                               | Unique index on `sprint_commitments (sprint_id, task_id)`         |
| A past sprint keeps its results after a task is deleted      | `sprint_commitments.task_id` is nullable, with `nullOnDelete`     |
| A weekly task makes one task for each date                   | Unique index on `tasks (recurrence_template_id, recurrence_date)` |
| A task stays after its template is deleted                   | `tasks.recurrence_template_id` uses `nullOnDelete`                |
| A sprint has one retrospective                               | Unique `retrospectives.sprint_id`                                 |
| A user is in a team one time                                 | Unique index on `team_members (team_id, user_id)`                 |
| Deleting a team, area, project, or task removes its children | `cascadeOnDelete` on each child foreign key                       |

Some rules are in the code, not in the schema:

- A task can be in only one current or upcoming sprint (`Task::scopeAvailableForSprint`, checked in `SprintTaskRules`).
- Story points must be on the Fibonacci scale (`StoryPoints` enum).
- Only a parent task has story points. Subtasks have none, so they do not change the sprint points.

The reasons for the commitment copies and the weekly templates are in [ADR 0004](decisions/0004-sprint-commitment-snapshots.md) and [ADR 0005](decisions/0005-weekly-tasks-from-templates.md).
