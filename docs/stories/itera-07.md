# ITERA-07: Priority order of areas and projects

> As a student, I want to change the order of my areas and projects so that I can tell the system which responsibilities matter more to me.

- **Sprint:** 2
- **Requirements:** FR-2, FR-5, NFR-3 (a way to move rows without a mouse)
- **Pull request:** [#11](https://github.com/MostlyWhat/Itera/pull/11), with changes in [#13](https://github.com/MostlyWhat/Itera/pull/13)
- **Status:** Done

## Acceptance criteria

- [x] Users can change the order of their areas and projects, and the system saves the change.
    - Tests: `users can save a new order of their areas`, `users can save a new order of the projects in an area`, `archived areas keep their place after the ordered areas`
- [x] Users can drag a row to a new place. Move up and move down buttons give the same result without a mouse.
    - Tests: `the priority page lists the stack and the open tasks in stack order`, `an order must name areas and projects of the right team and area`
- [x] A new order changes only the `position` column. Deadlines, task statuses, and story points stay the same.
    - Tests: `a new order does not change deadlines, statuses, or story points`, `the sprint backlog and the board follow the priority stack`

## Implemented features

| Part          | Change                                                                                                                                                                                                       |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Database      | No migration. `areas.position` and `projects.position` exist from ITERA-02.                                                                                                                                  |
| Strategy      | `App\Priority\TaskOrder` (the interface) and `StackOrder`: area, then project, then the nearest deadline.                                                                                                    |
| Action        | `SavePriorityOrder` saves a list of ids as positions 1 to n, in one transaction.                                                                                                                             |
| Requests      | `OrderAreasRequest` accepts only areas of the current team. `OrderProjectsRequest` accepts only projects of the area in the URL.                                                                             |
| Routes        | `GET priority`, `PUT areas/order`, `PUT areas/{area}/projects/order`.                                                                                                                                        |
| Priority page | `PriorityStack` shows the areas. Each row has a drag handle and a menu with **Move up**, **Move down**, **Move to top**, **Move to bottom**, and **Order projects**. Alt+Up and Alt+Down move a focused row. |
| Queue         | The Priority page shows the open tasks in stack order, so a move shows its effect at once.                                                                                                                   |
| Other pages   | The sprint backlog and the board sort with `TaskOrder`.                                                                                                                                                      |

## How it works

1. A drag, a menu item, or Alt+Up and Alt+Down changes the order on screen and sends the new list of ids at once.
2. The form request checks that each id belongs to the current team, or to the area in the URL. Another user gets 403.
3. `SavePriorityOrder` writes positions 1 to n. Rows that are not in the list, such as archived areas, keep their order after them.
4. `Team::areas()` and `Area::projects()` sort by `position`, then by `id`, so equal positions keep a stable order.
5. `StackOrder::apply()` sorts a task query by joining the project and the area. `StackOrder::sort()` sorts loaded tasks in the same order.
6. A status message tells screen readers the new place of a moved row. With reduced motion, rows move with no animation.

Later changes: ITERA-08 adds two more strategies. PR #13 replaced the arrow buttons on each row with the row menu and the Alt+arrow keys, and put the stack in an accordion.

## Tests

| File                                        | What it checks                                                                                                             |
| ------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Areas/PriorityOrderTest.php` | Save the orders, archived areas, no change to tasks, id validation, other users, the Priority page, the backlog, the board |
| `tests/Unit/Priority/TaskOrderTest.php`     | `StackOrder::sort()`: top area and project first, deadlines in a project, and ties                                         |
| `tests/Unit/ArchitectureTest.php`           | Each class in `App\Priority` implements `TaskOrder`                                                                        |

Run them: `php artisan test --filter="PriorityOrder|TaskOrder"`

## Consequences

- **Decision:** use the Strategy pattern from the start, with one strategy. Pages ask the container for `TaskOrder` and do not know which order they get. ITERA-08 then adds modes with no change to the pages.
- **Decision:** each strategy has a SQL form (`apply`) and a PHP form (`sort`). Lists from the database use SQL, and the tasks of one sprint use PHP.
- **Easier:** a new order changes one integer column. Tasks, deadlines, and points never change.
- **Harder:** the order exists twice in each strategy. The unit tests check the PHP form, and the feature tests check the SQL form.
