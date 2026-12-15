# Changelog

All notable changes to `laranail/package-scaffolder` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2026-12-15

### Changed -- `laravel/framework` floor raised to 13.46

- `laravel/framework` now requires `^13.46`. Releases from 13.0.0 to 13.45.x are named by security
  advisories published on 2026-11-17, 2026-11-24, 2026-12-02 and 2026-12-09, and Composer's security
  blocking refuses them, so no installation could resolve to them anyway; the constraint now says so.

### Added

- Every package generated from the Laravel blueprint ships the credential guard,
  `tests/Architecture/NoLiteralCredentialsTest.php`, with its own `Architecture` testsuite. It fails
  on a literal credential in the tests and on a compound `TestCredentials` purpose. The
  blueprint's `TestCase::createUser()` now generates its password instead of using a literal.
- **`laranail::package-scaffolder-artifacts` publish tag** for `config/artifacts.php`, published to
  `config/laranail/package-scaffolder/artifacts.php`. The configuration docs already described it as
  a published file, but only `config.php` had a tag, so it could not be published at all.
- **Vendor-prefixed environment variables**: `LARANAIL_PACKAGE_SCAFFOLDER_ARTIFACT_DEFAULT_NAMESPACE`,
  `_ARTIFACT_DEFAULT_ENTITY`, `_ARTIFACT_DEFAULT_FLAVOR`, `_MODULE_VENDOR`, `_MODULE_AUTHOR_NAME` and
  `_MODULE_AUTHOR_EMAIL`. Each is read first; the old unprefixed name is the fallback.
- **A one-line deprecation warning when a command is invoked by a bare alias**, naming the
  vendor-scoped command to use instead. Implemented once, by `laranail/console`'s shared
  `WarnsOnDeprecatedAlias` trait, which every command uses through its base class or directly; a test
  reads the live Artisan registry to assert all 70 do.
- **The module repository is registered as `laranail.package-scaffolder.modules`**
  (`ModulesServiceProvider::CONTAINER_ALIAS`), beside `Contracts\RepositoryInterface`. Container
  aliases share one flat map with the host and every other package, so the name carries the vendor
  and slug. `NamingConventionTest` reads the live container and Artisan registries through
  package-tools' `AssertsRegisteredNames` and fails on any bare name the package owns that is not a
  declared deprecated alias.

### Changed

- **A guard now keeps literal credentials out of the tests**, and every generated credential's
  purpose a single word. `NoLiteralCredentialsTest` runs package-tools' `AssertsNoLiteralCredentials`
  over `tests/`, so secret scanning has nothing to report. Requires
  `laranail/package-tools ^0.1.10`.
- `laravel/framework ^13.0` is now declared in `require`. `src/` uses `AliasLoader`, `AuthorizesRequests`, `DispatchesJobs`, `AboutCommand` and others from `Illuminate\Foundation`, which no `illuminate/*` component ships, so the dependency only arrived through the host application.
- **Internal calls use the vendor-scoped command names.** `ModuleGenerator`, `ModelMakeCommand`,
  `SeedMakeCommand`, `ComponentClassMakeCommand`, `InstallCommand` and the migrate / migrate-fresh /
  migrate-refresh commands called sibling commands by their bare `module:*` names; they now call
  `laranail::package-scaffolder.*`, so no internal call prints the new deprecation warning. The test
  suite likewise invokes the scoped names, and a source scan keeps both that way.
- **The Laravel Boost guideline and skill name the vendor-scoped commands.**
  `resources/boost/guidelines/core.blade.php` and the `laranail-scaffolder-development` skill
  (`SKILL.md` and its `generators`, `architecture`, `artifacts` and `testing` rules) told AI agents to
  run `module:make-*`, `module:*` and `make:artifact`, which now print a deprecation warning. Every
  reference is now `laranail::package-scaffolder.<command>`, and the guidance says the bare names are
  deprecated aliases. `BoostGuidanceCommandNamesTest` scans `resources/boost/**` for bare command
  references and checks every scoped name it cites against the live Artisan registry.
- **Install docs agree on `composer require laranail/package-scaffolder`** (no `--dev`). The README
  said `--dev`; installation and getting-started did not. Modules generated with
  `laranail::package-scaffolder.make` extend this package's `ModuleServiceProvider` and are booted by
  its provider at runtime, so a `--no-dev` production install would break them.
- **The bare-alias warning now comes from `laranail/console`'s shared `WarnsOnDeprecatedAlias`.**
  Each command lists its old name in `$deprecatedCommandAliases` (was Laravel's `$aliases`), so the
  same names stay registered and the warning text is unchanged. On a terminal the warning goes to
  stderr with `laranail/console` v0.1.6, which carries laranail/console#77;
  with v0.1.5 it is the first line of stdout, because a Laravel command wraps the terminal output in
  an `OutputStyle` that release did not see through. Under `Artisan::call()` it appears in
  `Artisan::output()`. The exit code and the rest of the output match the scoped name's;
  `DeprecatedAliasTest` asserts both on a terminal-like output, and pins the stream to the installed
  console release.
- **Internal code resolves the repository as `laranail.package-scaffolder.modules`.** Every command,
  trait, the Lumen provider, the `module()` / `module_path()` helpers and the `Module` facade
  accessor used the bare `modules` alias. A facade swap (`Module::swap()`) now replaces the scoped
  name, which is what every internal call resolves.
- Requires `laranail/console ^0.1.5` (the first release with the shared `WarnsOnDeprecatedAlias`) and
  `laranail/package-tools ^0.1.4` (`AssertsRegisteredNames` with `vendor/` and `tests/` excluded from
  the package's scope).

### Deprecated

- **The bare command aliases** — `make:artifact` and all 69 `module:*` names (`module:make`,
  `module:migrate`, `module:make-model`, …). They stay registered and run the same command, with a
  warning; use `laranail::package-scaffolder.<command>`. Removal no earlier than the next minor
  after 0.1.
- **The unprefixed environment variables** `ARTIFACT_DEFAULT_NAMESPACE`, `ARTIFACT_DEFAULT_ENTITY`,
  `ARTIFACT_DEFAULT_FLAVOR`, `MODULE_VENDOR`, `MODULE_AUTHOR_NAME` and `MODULE_AUTHOR_EMAIL`. Still
  read as fallbacks; use the `LARANAIL_PACKAGE_SCAFFOLDER_` names. Removal no earlier than the next
  minor after 0.1.
- **The `modules` container alias.** Still an alias of `Contracts\RepositoryInterface`, so
  `app('modules')` and `$app['modules']` (the nwidart/laravel-modules name) resolve the same
  repository; use `laranail.package-scaffolder.modules` or the interface. It stays a plain alias, so
  it raises no runtime notice. Removal no earlier than the next minor after 0.1.
- **`Commands\Concerns\WarnsOnDeprecatedAlias`** (this package's trait). It now composes
  `laranail/console`'s trait of the same name and still warns on every plain alias of a command that
  uses it, so a command outside this package keeps working. This package's commands no longer use it.
  Use `Simtabi\Laranail\Console\Tools\Commands\Concerns\WarnsOnDeprecatedAlias` with
  `$deprecatedCommandAliases`. Removal no earlier than the next minor after 0.1.

### Fixed

- The Laravel blueprint (`stubs/blueprints/laravel`) required `laranail/console ^1.1` and
  `laranail/package-tools ^3.0`. Neither exists: both are on the `0.1` line. It also declared no
  repositories, so a package generated from it could resolve those names only from Packagist,
  which the family excludes. It now requires `^0.1` and `^0.1.11` through the family's vcs
  repositories, with Packagist excluded for `laranail/*`.
- **The module repository is one shared instance again.** `ContractsServiceProvider` re-bound `RepositoryInterface` with `bind()` over the singleton `LaravelModulesServiceProvider` registers, so every `app(RepositoryInterface::class)`, `app('modules')` and `app('laranail.package-scaffolder.modules')` built a fresh repository: a location added with `addLocation()` or a stub path set with `setStubPath()` was lost on the next resolve, and the `Module` facade (which caches its instance) disagreed with the container. It now uses `bindIf()`, so the singleton stands. On Lumen the re-bind also swapped `LumenFileRepository` for `LaravelFileRepository`; Lumen now gets its own. **Behaviour change:** state set on the repository now persists across resolves within a process. The module path is still read from `laranail.package-scaffolder.modules.paths.modules` on every call, as before. Inherited from nwidart/laravel-modules.

- **The Laravel Boost guidance cited config keys, files and publish tags that no longer exist.**
  It pointed agents at `config('artifacts.features')`, `config/modules.php`,
  `Module::config('modules.namespace')` and `vendor:publish --tag="stubs"`, all renamed in 0.1.0
  without a fallback, so an agent following it read null or published nothing. It now cites
  `config('laranail.package-scaffolder.artifacts.features')`,
  `config/laranail/package-scaffolder/modules.php`, `Module::config('namespace')` and the
  `laranail::package-scaffolder-config` / `-artifacts` / `-stubs` tags.
  `BoostGuidanceConfigReferencesTest` checks every package config key, config file path and
  publish tag the guidance cites against the booted app's config, publish map and
  `publishableGroups()`.

## [0.1.0] - 2026-08-15

### Changed

- **Config keys are vendor-scoped.** `config('modules.*')` → `config('laranail.package-scaffolder.modules.*')`
  and `config('artifacts.*')` → `config('laranail.package-scaffolder.artifacts.*')`, published to
  `config/laranail/package-scaffolder/modules.php`. Laravel's config repository is a flat map, and
  `modules` and `artifacts` are names an application would very plausibly use for its own files.

- **Publish tags are vendor-scoped:** `config`, `stubs` and `vite` → `laranail::package-scaffolder-config`,
  `-stubs`, `-vite`. A tag of `config` is about as generic as one can get — `vendor:publish --tag=config`
  fired every package that claimed it, in registration order.

- **A generated module's own config publishes under `<module>-config`,** not the bare `config` every
  module used to share, so `vendor:publish --tag=config` no longer fires all of them at once. The
  module's name and not `laranail-`: `ModuleServiceProvider` is the base class a *consuming
  application's* modules extend, so that name belongs to the application. Its Blade component
  prefix is left alone for the same reason — it is the application's module namespace, not this
  package's.

The suite runs and passes: 483 tests, 1289 assertions. An earlier note here claimed it executed
zero tests — that was a stale autoloader, not an empty suite, and it hid 161 broken tests that the
rename had caused. Those are fixed.

Initial public release.
