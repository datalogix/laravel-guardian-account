# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
composer test                                  # vendor/bin/pest; always writes clover.xml, so it needs Xdebug (coverage mode) or PCOV: `composer test -- --no-coverage` without one
XDEBUG_MODE=coverage vendor/bin/pest --coverage --min=100   # the 100% coverage CI requires
vendor/bin/pest --filter 'records what changed'
vendor/bin/pest tests/Feature/Auth/EmailChangeTest.php
composer lint                                  # Pint (--test --blade), PHPStan and Rector (--dry-run); composer format applies Rector and Pint. Pint --blade needs `npm install` first
npm run lint && npm run typecheck              # ESLint + Prettier (checking, also README.md and docs) and vue-tsc/tsc on the Inertia pages, against the core's components in vendor/; npm run format fixes
```

- The core comes from `../laravel-guardian` through a symlinked path repository; without that folder, as in CI, from Packagist. A change the plugin needs from the core is made in `../laravel-guardian`, never worked around here. tallkit isn't in `require-dev`: `composer require --dev datalogix/tallkit:@dev` installs it from `../tallkit` to run `tests/Tallkit`, skipped without it; revert `composer.json` after.
- CI: `.github/workflows/datalogix.yml` calls the shared `datalogix/workflows` package pipeline, with `variants` (the tests without each optional package and with inertia-laravel 2), the real databases (`database` with `database-on: newest`) and `js-composer` for the typecheck of the pages; `.github/workflows/tests.yml` calls the core's `plugin.yml` with `inertia-pages` and `tallkit` on.
- The npm scripts need Node ^22.22.2, ^24.15.0 or 26+ (`engines.node`).

## Tests

- `tests/TestCase.php` extends the core's `Datalogix\Guardian\Testing\TestCase`, adding the account provider and the fixture views. `fortressesForCurrentTest()` gives every test fortress a notifier of `email_changed` (`notifiesOfEmailChanges()`, like the notifications plugin), without which `validate()` refuses the e-mail change; a `FortressRegistry` built in a test calls it itself. It doesn't load the plugin's migration: a test needing the profile columns uses `MigratesProfileColumns` (`tests/Concerns`).
- `tests/Pest.php` binds each folder of `tests/Feature` to its base class one by one: a new folder needs its line there. `Feature/Framework/Inertia` uses `InertiaTestCase` and the `inertia` group; `tests/Tallkit` (group `tallkit`) and `tests/Blade` render the two sets of bundled Livewire views.
- A test needing other options goes in a file of its own, `<Name><Variant>Test.php` (like `ProfileWithoutProfileTest.php`), choosing them in `defineEnvironment()`; helpers shared by files are traits in `tests/Concerns`.
- `tests/Unit` must not boot Laravel.

## Architecture

The plugin adds the pages where logged-in users manage their account (account page, profile, password update, e-mail change and its undo) to a Guardian fortress, using only the core's extension points.

- **`AccountPlugin`**: one instance per fortress (`AccountPlugin::make(...)`). Its `setUp()` registers the pages `account`, `profile`, `update-password`, `change-email` and `undo-email-change` (Livewire components and Inertia controllers) and their features, the `account` page prop and `*.top` slot (the link back to the account page, `BackToAccount` in Inertia), the authenticated pages `profile`, `update-password` and `change-email`, the persistent `ApplyProfileLocale` middleware, the migration (only when `usesUserColumns()`) and the `email-change` e-mails. `validate()` requires the fortress's password confirmation and something notifying `email_changed` to the old address (`$fortress->notifiesUsersOf()`, like the notifications plugin) when `changeEmail` is on, and its password reset while e-mail changes can be undone (undoing replaces the password). `configure()` takes the options, only changing what is passed; `update-password` is on by default, and a `profile*` option turns the profile on.
- **`AccountServiceProvider`**: `registerPluginFiles('guardian-account', ...)`, the account events (`AccountPageEvent`), `HumanTime` in the profile's time zone and the listeners of the core's events (`CollectingUserData`, `ForgettingUserData`, which deletes the photo).
- `src/Actions` and `src/Http/Responses` are resolved through the container, like the core's; `src/Support/Auth/EmailChangeUndo` and `src/Http/Controllers/EmailChangeController` handle the links of the e-mail change.
- **Pages**: Livewire views in `resources/views/{tallkit,blade}`, Inertia pages in `resources/js/{vue,react}` (with `slots/` and `components/`), translated with `t()` from `resources/lines.json`.
- `resources/boost/guidelines/core.blade.php` is the Laravel Boost guideline: it follows `docs/account.md`.

## Conventions

Shared by every plugin and copied from the core's `CLAUDE.md` and `docs/writing-plugins.md#conventions`: a change to one of them goes to all of them.

- Vocabulary: always `login`, `register` and `logout` (never sign in/up/out), in names, events, URLs, texts and prose; the state of a logged-in user is `authenticated*` in names; the value a user types to log in is `identifier`. The UI says "Log in", "Log out", "Register"; pt-BR "Entrar", "Sair", "Criar conta".
- Separators in names: `.` for config, session keys, route names and request attributes; `:` for commands, cache and throttle keys; `-` for publish tags, page keys, slugs, registered names and the parts of session keys; `_` for columns, config keys, account event values, their detail keys and cookies.
- Options of a page in `configure()` start with its key in camelCase, even for a single page (`deleteAccount` toggles it; `deleteAccountRouteAction`, `…RouteSlug`, `…RouteName`, `…Response`, `…MaxAttempts`, `…Layout`, `…Aliases` go to `configureFeature()`, `Response`/`MaxAttempts` only where it posts); an option about what only one page does carries its prefix too, the others are plain; durations end with their unit (`linkExpireMinutes`, `expire_hours`).
- Config in `config/guardian-{plugin}.php` keeps `tables.*` and `columns.*`, each key the default name without `guardian_` and the plugin's prefix. Migrations are dated `2026_01_01` in the plugin's range (`0000xx` the core, then alphabetically `0001xx` account, `0002xx` activity, `0003xx` br, `0004xx` devices, `0005xx` email-login, `0006xx` invitations, `0007xx` notifications, `0008xx` oauth, `0009xx` password-policy, `0010xx` privacy, `0011xx` sessions, `0012xx` two-factor, then `0013xx` passkeys).
- No `@internal`: what isn't API is `protected`/`private`; every public member is API.
- Before 1.0, breaking changes are done directly (commits like `refactor!:`, released as the next minor), with no `@deprecated` shims or fallbacks.
- English texts are the translation keys; new strings also go in `resources/lang/pt_BR.json`. `tests/Unit/TranslationsTest.php` checks them.
- Docs: `docs/<plugin>.md` and its `docs/README.md` menu, in the order of `docs/writing-plugins.md#conventions`; links to the core or another plugin are their GitHub URLs. The README only links to them and tells how to test.
- Issues and pull requests: English
- Commits: Conventional Commits
