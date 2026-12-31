# Changelog

All notable changes to `filament-passkeys` are documented in this file. Each section is written automatically from the GitHub release notes when a release is published — do not edit it by hand.

## v1.7.1 - 2026-12-31

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Dependencies

* chore(deps): Bump the github-actions group across 1 directory with 4 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/36
* chore(deps): Bump the npm group across 1 directory with 2 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/34

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.7.0...v1.7.1

## v1.7.0 - 2026-12-31

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Dependencies

* chore(deps): Bump trufflesecurity/trufflehog from 3.99.8 to 3.99.9 in the github-actions group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/30
* chore(deps): Bump the github-actions group with 2 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/31

#### Other

* fix: sign in with a passkey only as a user of the panel's guard by @webard in https://github.com/happenv-com/filament-passkeys/pull/37
* fix: confirm the current password before passkeys are changed by @webard in https://github.com/happenv-com/filament-passkeys/pull/38

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.6.3...v1.7.0

## v1.6.3 - 2026-11-21

#### Highlights

- **Ceremony options are consumed atomically.** Storing and reading them back run under one cache lock per ceremony (`Cache::withoutOverlapping()`), so two overlapping answers can no longer both use the same options. **Requires Laravel 12.47 or newer** (`illuminate/cache ^12.47 || ^13.0`).
- **The passkeys table on the profile loads once per render** instead of once per evaluation (17 queries → 1 for two passkeys), independent of any `passkeys` relation the app preloaded.

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Other

* fix: consume ceremony options atomically by @webard in https://github.com/happenv-com/filament-passkeys/pull/28
* fix: load the passkeys table once per render by @webard in https://github.com/happenv-com/filament-passkeys/pull/29

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.6.2...v1.6.3

## v1.6.2 - 2026-11-21

#### Highlights

- **Passkey ceremonies survive overlapping requests.** The options of the set-up, the multi-factor challenge and the "Sign in with a passkey" button are now kept in the cache, keyed by the session ID, instead of the session. A polling widget or a second tab could write the session back mid-ceremony and make it fail with "We could not register your passkey". The cache must be shared by every server, as Filament's own multi-factor providers already require.

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Dependencies

* chore(deps): Bump the github-actions group with 2 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/25
* chore(deps-dev): Bump prettier from 3.9.10 to 3.10.1 in the npm group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/26

#### Other

* fix: keep ceremony options in the cache so overlapping requests cannot drop them by @webard in https://github.com/happenv-com/filament-passkeys/pull/27

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.6.1...v1.6.2

## v1.6.1 - 2026-11-11

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Other

* test: boot Livewire after Filament so the first test gets the partials hook by @webard in https://github.com/happenv-com/filament-passkeys/pull/23
* chore: keep dev-only files out of the Composer dist archive by @webard in https://github.com/happenv-com/filament-passkeys/pull/24

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.6.0...v1.6.1

## v1.6.0 - 2026-11-11

### Highlights

- **Requires `laravel/passkeys` ^0.3.** New passkeys get hex-encoded user handles, which fixes passkey logins on iOS Safari. Existing passkeys keep working. Invalid assertions now return a validation error instead of a 500.
- Laravel 11 support is gone upstream. This package already supported only Laravel 12 and 13, so nothing changes for you.

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Other

* chore(deps): require laravel/passkeys ^0.3 by @webard in https://github.com/happenv-com/filament-passkeys/pull/22

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.5.3...v1.6.0

## v1.5.3 - 2026-11-11

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Other

* docs: ship a Laravel Boost skill by @webard in https://github.com/happenv-com/filament-passkeys/pull/21

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.5.2...v1.5.3

## v1.5.2 - 2026-11-10

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Fixes

* fix: return to the intended URL after signing in with a passkey by @webard in https://github.com/happenv-com/filament-passkeys/pull/20

#### Dependencies

* chore(deps): Bump the github-actions group with 2 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/19

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.5.1...v1.5.2

## v1.5.1 - 2026-11-05

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Fixes

* fix: harden related origins resolution and ordering by @webard in https://github.com/happenv-com/filament-passkeys/pull/18

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.5.0...v1.5.1

## v1.5.0 - 2026-11-05

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Features

* feat: related origin requests support, remember me and rate limit on passkey login by @webard in https://github.com/happenv-com/filament-passkeys/pull/17

#### Dependencies

* chore(deps-dev): Bump prettier from 3.9.7 to 3.9.9 in the npm group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/7
* chore(deps): Bump trufflesecurity/trufflehog from 3.97.5 to 3.97.9 in the github-actions group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/9
* chore(deps): Bump @simplewebauthn/browser from 11.0.0 to 14.0.0 by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/8
* chore(deps): Bump the github-actions group with 3 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/12
* chore(deps): Bump zizmorcore/zizmor-action from 0.6.4 to 0.7.1 in the github-actions group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/14
* chore(deps-dev): Bump prettier from 3.9.9 to 3.9.10 in the npm group by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/13
* chore(deps): Bump the github-actions group with 2 updates by @dependabot[bot] in https://github.com/happenv-com/filament-passkeys/pull/15

#### Other

* ci: run Copilot code review on GitHub-hosted runners by @webard in https://github.com/happenv-com/filament-passkeys/pull/10
* chore: configure Laravel Moat by @webard in https://github.com/happenv-com/filament-passkeys/pull/11

### New Contributors

* @dependabot[bot] made their first contribution in https://github.com/happenv-com/filament-passkeys/pull/7

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.4.2...v1.5.0

## v1.4.2 - 2026-09-26

<!-- Release notes generated using configuration in .github/release.yml at 1.x -->
### What's Changed

#### Other

* ci: adopt the Happenv package standard by @webard in https://github.com/happenv-com/filament-passkeys/pull/5
* fix: start the prompt per challenge, not per page load by @webard in https://github.com/happenv-com/filament-passkeys/pull/6

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.4.1...v1.4.2

## v1.4.1 - 2026-09-24

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.4.0...v1.4.1

## v1.4.0 - 2026-09-24

## What's Changed

* Drop the notification after signing in with a passkey by @webard in https://github.com/happenv-com/filament-passkeys/pull/2
* Support multiple passkeys per user by @webard in https://github.com/happenv-com/filament-passkeys/pull/1
* Support Filament v4 next to v5 by @webard in https://github.com/happenv-com/filament-passkeys/pull/3
* Check in CI that resources/dist matches the sources by @webard in https://github.com/happenv-com/filament-passkeys/pull/4

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.3.0...v1.4.0

## v1.3.0 - 2026-09-23

**Full Changelog**: https://github.com/happenv-com/filament-passkeys/compare/v1.0.0...v1.3.0
