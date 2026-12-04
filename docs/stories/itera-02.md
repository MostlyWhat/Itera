# ITERA-02: Areas and projects

> As a student, I want to create areas and projects so that I can separate my classes, work, and personal responsibilities.

- **Sprint:** 1
- **Requirements:** FR-2
- **Pull request:** [#3](https://github.com/MostlyWhat/Itera/pull/3)
- **Status:** Done

## Acceptance criteria

- [x] Users create areas and add projects under them.
    - Tests: `users can create an area`, `users can add a project to their area`, `a new area goes to the end of its team list`, `a new project goes to the end of its area list`
- [x] Users rename and archive their areas and projects.
    - Tests: `users can rename their area`, `users can archive and restore their area`, `users can rename their project`, `users can archive and restore their project`, `archiving an area keeps its projects`
- [x] The changes are saved, and only the owner can change their areas and projects.
    - Tests: `users cannot rename or archive the area of another user`, `users cannot change the projects of another user`, `users cannot open the areas page of another team`

## Implemented features

| Part     | Change                                                                                                                                                             |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Database | `areas` (team_id, name, position, archived_at) and `projects` (area_id, name, description, position, archived_at).                                                 |
| Models   | `Area` and `Project`. Both use the `Archivable` trait.                                                                                                             |
| Requests | `SaveAreaRequest` and `SaveProjectRequest`: the name is required, at most 100 characters, and trimmed. A project description is optional, at most 2000 characters. |
| Policies | `AreaPolicy` and `ProjectPolicy`: only members of the team can change a record.                                                                                    |
| Routes   | `POST areas`, `PATCH areas/{area}`, `POST` and `DELETE areas/{area}/archive`, and the same for projects.                                                           |
| Pages    | The Projects page lists the areas and their projects, with rename and archive in a menu. The Archive page lists archived areas and projects with Restore.          |

## How it works

1. A new area or project gets the next `position` in its list, so it goes to the end.
2. The form request trims the name and validates it. The policy checks the team. Another user gets 403.
3. **Archive** sets `archived_at` with `Archivable::archive()`. The record and its tasks stay in the database, so sprint history keeps working. **Restore** clears `archived_at`.
4. The Projects page shows only active records. `ArchiveController` shows the archived ones.
5. A project cannot go into an archived area. `ProjectController::store()` checks this before it saves.
6. Deleting a team deletes its areas, and deleting an area deletes its projects (`cascadeOnDelete`).

Later changes: ITERA-03 moved the list of areas into the Projects page, so `GET areas` now redirects there. ITERA-07 uses `position` for the priority stack.

## Tests

| File                                       | What it checks                                                                        |
| ------------------------------------------ | ------------------------------------------------------------------------------------- |
| `tests/Feature/Areas/AreaTest.php`         | Create, validate, rename, archive, restore, the Archive page, and other teams         |
| `tests/Feature/Areas/ProjectTest.php`      | Create, validate, rename, archive, restore, descriptions, archived areas, other users |
| `tests/Feature/Models/AreaProjectTest.php` | List positions, archive and restore, and delete with the team                         |

Run them: `php artisan test --filter="AreaTest|ProjectTest|AreaProjectTest"`

## Consequences

- **Decision:** archive instead of delete. A past sprint links to tasks in these projects, so a delete would break the history.
- **Decision:** the `Archivable` trait holds the archive behavior, so areas and projects share one implementation.
- **Easier:** a student can hide a finished class and bring it back next term.
- **Harder:** every list must filter out archived records. The models and the queries do this, and the tests check the active and archived lists.
