# How to write a story document

Write one story document for each Jira story, in the same pull request as the code. The document is the record of what the story delivers and why it works that way.

## Steps

1. Copy the [template](#template) into `docs/stories/itera-NN.md`. Use the Jira key in lowercase, with two digits.
2. Copy the story sentence and the acceptance criteria from Jira, word for word.
3. Fill in each section from the code, the tests, and the pull request. Read the code before you write a fact about it.
4. Add the story to the table in [README.md](README.md), with the pull request link.
5. Run `pnpm run check:fix` to format the tables.

## Sections

| Section              | What to write                                                                                                   |
| -------------------- | --------------------------------------------------------------------------------------------------------------- |
| Header list          | The sprint, the requirements (FR and NFR numbers), the pull request, and the status.                            |
| Acceptance criteria  | Each criterion from Jira as a checkbox. Under each one, give the names of the tests that prove it.              |
| Implemented features | A table with one row for each part: database, model, action, query, request, policy, route, page, component.    |
| How it works         | The path through the code, in numbered steps when the order matters. Give the class and the file for each step. |
| Tests                | Each test file, and what it checks. Give the command that runs them.                                            |
| Consequences         | The decisions of the story, what they make easier, what they make harder, and the limits.                       |

## Rules

- **One fact, one source.** Every class name, route, column, and test name must exist in the code. Search for it before you write it.
- **Current behavior.** When a later story changes this story's feature, update this document and name the later story.
- **Test names exactly.** Copy a test name from the `test('...')` line, so a reader can find it with a search.
- **Short and plain.** Use the ASD-STE100 style of the other docs: active voice, simple tenses, one instruction in each sentence, and no sentence over 25 words.
- **No secrets.** Do not put keys, passwords, tokens, or real user data in a story document.
- **Links.** Link to other documents with a relative path, for example `[Architecture](../architecture.md)`.

## Template

```markdown
# ITERA-NN: Title

> As a student, I want ... so that ...

- **Sprint:** N
- **Requirements:** FR-N, NFR-N
- **Pull request:** [#N](https://github.com/MostlyWhat/Itera/pull/N)
- **Status:** Done

## Acceptance criteria

- [x] Criterion from Jira, word for word.
    - Tests: `test name`, `test name`

## Implemented features

| Part     | Change |
| -------- | ------ |
| Database |        |
| Backend  |        |
| Frontend |        |

## How it works

1. Step, with the class and the file.

## Tests

| File                        | What it checks |
| --------------------------- | -------------- |
| `tests/Feature/...Test.php` |                |

Run them: `php artisan test --filter=...`

## Consequences

- **Decision:** what the story chose.
- **Easier:** what this makes easier.
- **Harder:** what this makes harder, and how the code handles it.
```
