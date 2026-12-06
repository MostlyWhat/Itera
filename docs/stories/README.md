# User stories

One document for each Jira story of the ITERA project. Each document gives the acceptance criteria, what the story added, how it works, the tests that prove it, and the consequences of its decisions. The file name is the Jira key in lowercase, for example `itera-04.md`.

To write a new story document, follow [How to write a story document](writing-guide.md).

| Story                   | Title                                   | Sprint | Requirements       | Pull request                                       | Status |
| ----------------------- | --------------------------------------- | ------ | ------------------ | -------------------------------------------------- | ------ |
| [ITERA-01](itera-01.md) | Account and sign-in                     | 1      | FR-1, NFR-1, NFR-6 | [#2](https://github.com/MostlyWhat/Itera/pull/2)   | Done   |
| [ITERA-02](itera-02.md) | Areas and projects                      | 1      | FR-2               | [#3](https://github.com/MostlyWhat/Itera/pull/3)   | Done   |
| [ITERA-03](itera-03.md) | Tasks with deadlines and story points   | 1      | FR-3               | [#5](https://github.com/MostlyWhat/Itera/pull/5)   | Done   |
| [ITERA-04](itera-04.md) | Weekly sprint selection                 | 1      | FR-6, FR-11        | [#6](https://github.com/MostlyWhat/Itera/pull/6)   | Done   |
| [ITERA-05](itera-05.md) | Kanban board                            | 1      | FR-7, NFR-3        | [#7](https://github.com/MostlyWhat/Itera/pull/7)   | Done   |
| [ITERA-06](itera-06.md) | Subtasks                                | 2      | FR-4               | [#10](https://github.com/MostlyWhat/Itera/pull/10) | Done   |
| [ITERA-07](itera-07.md) | Priority order of areas and projects    | 2      | FR-2, FR-5, NFR-3  | [#11](https://github.com/MostlyWhat/Itera/pull/11) | Done   |
| [ITERA-08](itera-08.md) | Sorting modes                           | 2      | FR-5               | [#12](https://github.com/MostlyWhat/Itera/pull/12) | Done   |
| [ITERA-09](itera-09.md) | Weekly recurring tasks                  | 2      | FR-10, NFR-4       | [#14](https://github.com/MostlyWhat/Itera/pull/14) | Done   |
| [ITERA-10](itera-10.md) | Sprint review and unfinished work       | 2      | FR-8, FR-9         | [#15](https://github.com/MostlyWhat/Itera/pull/15) | Done   |
| [ITERA-11](itera-11.md) | Sprint history and capacity suggestions | 3      | FR-9, FR-11, NFR-4 | [#19](https://github.com/MostlyWhat/Itera/pull/19) | Done   |
| [ITERA-12](itera-12.md) | Use on computer and phone               | 3      | NFR-2, NFR-3       | [#20](https://github.com/MostlyWhat/Itera/pull/20) | Done   |

ITERA-12 (computer and phone) is in Sprint 3. It gets its document when its pull request merges.

## Work outside the stories

| Pull request                                       | Change                                                                |
| -------------------------------------------------- | --------------------------------------------------------------------- |
| [#1](https://github.com/MostlyWhat/Itera/pull/1)   | The UI base: the cobalt theme, the layouts, and the page updates      |
| [#4](https://github.com/MostlyWhat/Itera/pull/4)   | The deploy job waits for the new version on the live site             |
| [#8](https://github.com/MostlyWhat/Itera/pull/8)   | A review of the UI before Sprint 2                                    |
| [#13](https://github.com/MostlyWhat/Itera/pull/13) | Safari sent actions to the homepage, and a cleaner Priority page      |
| [#17](https://github.com/MostlyWhat/Itera/pull/17) | Unit, architecture, and frontend tests, coverage, and these documents |
