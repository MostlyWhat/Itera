# ITERA-01: Account and sign-in

> As a student, I want to create an account and sign in so that I can save my plans and keep them private.

- **Sprint:** 1
- **Requirements:** FR-1, NFR-1, NFR-6
- **Pull request:** [#2](https://github.com/MostlyWhat/Itera/pull/2)
- **Status:** Done

## Acceptance criteria

- [x] The system must allow users to register and sign in using valid account information.
    - Tests: `new users can register`, `users can authenticate using the login screen`
- [x] The system must show an error when incorrect or invalid information is entered.
    - Tests: `registration fails with invalid information` (5 cases), `registration fails when the email is already used`, `users can not authenticate with invalid password`, `users can not authenticate with an unknown email`, `users can not authenticate without an email or password`
- [x] The system must prevent users from viewing or changing another user's information.
    - Tests: `users cannot view the dashboard of another user`, `users cannot view the team settings of another user`, `users cannot change the team of another user`, `a profile update changes only the signed in user`, `users cannot take the email of another user`

## Implemented features

| Part           | Change                                                                                                                   |
| -------------- | ------------------------------------------------------------------------------------------------------------------------ |
| Authentication | Laravel Fortify: register, sign in, sign out, password reset, email verification, two-factor sign-in, and passkeys.      |
| Accounts       | `App\Actions\Fortify\CreateNewUser` validates the input and makes the user. Each new user gets a personal team.          |
| Team access    | `EnsureTeamMembership` returns 403 for a team URL of a team that the user is not a member of.                            |
| Settings       | Profile, password, two-factor, passkeys, and appearance pages under `/settings`.                                         |
| Tests          | New `tests/Feature/Auth/AccountPrivacyTest.php`, and more cases for invalid input in the registration and sign-in tests. |

## How it works

1. **Register.** Fortify sends the form to `CreateNewUser`. The rules in `App\Concerns\PasswordValidationRules` and `ProfileValidationRules` check the name, the email, and the password. On an error, Inertia shows the message next to the field, and no account exists.
2. **Personal team.** `CreateTeam` makes a personal team for the new user and makes it the current team. All plans belong to a team, so a personal team keeps them private.
3. **Sign in.** Fortify checks the email and the password, with a rate limit. A user with two-factor sign-in goes to the code page first. A passkey sign-in uses `@laravel/passkeys`.
4. **Email verification.** The app routes use the `verified` middleware. In `APP_ENV=local` only, `AppServiceProvider::configureLocalDevelopment()` marks new accounts as verified.
5. **Privacy.** Every app URL has the team slug. `EnsureTeamMembership` checks the membership before the controller runs. The profile update uses the signed-in user only, so a request cannot name another user.

## Tests

| File                                        | What it checks                                                                                           |
| ------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| `tests/Feature/Auth/RegistrationTest.php`   | A valid account, 5 kinds of invalid input, and an email that exists                                      |
| `tests/Feature/Auth/AuthenticationTest.php` | Sign in, sign out, wrong password, unknown email, empty fields, rate limit, two-factor, passkey redirect |
| `tests/Feature/Auth/AccountPrivacyTest.php` | Another user's dashboard, team settings, team, profile, and email                                        |
| `tests/Feature/Auth/*` (other files)        | Email verification, password reset, password confirmation, two-factor challenge                          |
| `tests/Feature/Settings/*`                  | Profile update, account deletion, and security settings                                                  |

Run them: `php artisan test --filter=Auth`

## Consequences

- **Decision:** use Fortify and the Laravel starter kit instead of custom authentication code. The security parts (hashing, rate limits, password reset tokens, two-factor) come from a maintained package.
- **Decision:** put each user's plans in a team, also for one user. The same access rule then works for personal plans and shared plans. See [Team scoping](../architecture.md#team-scoping).
- **Easier:** ITERA-02 to ITERA-10 only add a policy for each new model. The team check is already in the route group.
- **Harder:** every new route must go inside the `{current_team}` group, and every new model needs a policy. Each story adds a test for another team's data.
