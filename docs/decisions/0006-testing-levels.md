# 0006. Feature tests first, then unit and frontend tests

- Status: Accepted
- Story: none (quality work after Sprint 1)

## Context

Most of the rules in Itera live where a request, a policy, and the database meet: who can see a sprint, what the review saves, which tasks a sprint can take. A test of one class alone cannot show that these parts work together.

Some logic is pure: the task order, the target suggestion, the enum labels, the date helpers, and the small Svelte components. Those parts are faster and clearer to test alone.

## Decision

Use three levels, from the most tests to the fewest:

1. **Feature tests** (Pest, `tests/Feature`): one HTTP request against a fresh SQLite database. They check the response, the Inertia props, the database, and the 403 for another team.
2. **Unit tests** (Pest, `tests/Unit`): one class, with no database. Models are made in memory with `forceFill` and `setRelation`.
3. **Frontend tests** (Vitest through `vp test`, `resources/js/**/*.test.ts`): helpers and components in jsdom, as the Svelte testing docs recommend.

Also:

- Pest `arch()` tests in `tests/Unit/ArchitectureTest.php` check the layer rules.
- CI measures the PHP coverage with PCOV.
- No browser tests yet. Feature tests cover the full requests, and component tests cover the interaction.

## Consequences

- A change to a rule usually breaks a feature test, and the test name says which rule.
- Unit tests show the edge cases of the pure logic in one short file.
- A pure method can come out of a class to make it testable, for example `TargetSuggestion::fromPoints()`.
- Large pages, such as the review page, have no component tests. Their behavior is in the feature tests.
