# ADR-0100 — Close out the lapackr → package-tools / package-scaffolder migration

- **Status:** Accepted
- **Date:** 2026-05-11
- **Deciders:** Imani Manyara
- **Scope:** `laranail/package-scaffolder` + `laranail/package-tools`

## Context

The legacy `simtabi/lapackr` package (preserved on disk at
`/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools-old/lapackr/`)
was the precursor to today's two-package split:

- runtime base library → `laranail/package-tools`
- scaffolder + CLI surface → `laranail/package-scaffolder`

A "Phase 13 recursive lapackr analysis" was planned in the legacy
`.artifacts/legacy-plans-2026-05-05/PROJECT_PLANS/` queue and never
executed. The result was a partial migration — most of `lapackr`
landed in the new packages, but four classes of content were left
behind, and four pre-existing scaffolder bugs were left in the new
code. The migration plan at `.plans/package-tools-old-migration.md`
documents the audit.

Three new things forced a decision now:

1. The author asked us to inventory the gap and close it out so the
   old directory can be deleted.
2. The audit found four real defects in `package-scaffolder`
   (broken config keys, double-namespaced config reference, duplicate
   `$VIEW_NAMESPACE$`, two conventions for stub placeholders) that
   would silently break the scaffolder's default flow.
3. The author asked for namespaced, centralised config access so the
   key-typo / key-collision class of bug can't recur.

## Decision

### Migrate

| What | From | To |
|---|---|---|
| Abstract HTTP base controllers | `lapackr/src/Http/Controllers/{Web,Api}Controller.php` | `package-tools/src/Http/Controllers/{Web,Api}Controller.php` |
| Legacy placeholder aliases (`$LICENSE_TYPE$`, `$NAME_*$`, `$VENDOR_NAME_*$`, `$BLADE_VIEWS_SRC$`) | `lapackr/src/Commands/GeneratePackage.php` | `package-scaffolder/src/Scaffolder/Support/PlaceholderResolver::resolveLegacyAliases()` |
| Full CRUD stub bundle (Web + Api controllers, Create/Update/Get requests, Resource, Repository pair, RouteServiceProvider, edit/create views, DatabaseSeeder) | `lapackr/stubs/src/{Http,Repositories,Providers}` + `lapackr/stubs/resources/views/{create,edit}.blade.stub` | `package-scaffolder/stubs/` as **`--preset=crud`** overlay, not default |
| Git first-publish workflow | `lapackr:package:publish` | `packager:git init` + `packager:git bootstrap --url=…` |
| Progress-bar UI for multi-step generate | `lapackr/src/Traits/HasProgressBar` | `package-tools/Concerns/Commands/HasProgressBar` (already ported); now wired into `GeneratePackageCommand` |

### Do **not** migrate

| What | Why |
|---|---|
| `Simtabi\Lapackr\Lapackr` (empty class) + `LapackrFacade` | Zero methods. Existed only because the original Spatie skeleton required a facade binding. No equivalent need now. |
| `lapackr:package:get` (zip download from GitHub/Bitbucket) | Composer + `git clone` cover the use case. Maintenance tax with no caller. |
| `sensiolabs/security-checker` integration | `sensiolabs/security-checker` is abandoned since 2019. Already replaced by `roave/security-advisories` (dev-dep) + `package-tools` `Services/Audit/OsvAuditService.php` + `package:audit`. |
| The `Wrapper` god-object pattern | Already replaced by composition: `PlaceholderResolver` + `StubGenerator` + `ManagesComposer` + `ScaffolderConfig`. |
| The `LaranailFacade` static dependency | The new packages depend only on Laravel + Symfony Process. Adding a `laranail/core` dependency would invert the dependency graph. |

### Fix in passing (out-of-scope for migration but blocking it)

These were pre-existing defects discovered during the gap audit:

- **B1**: `config('scaffolder.blueprint')`, `…output_path`, `…stubs_path`
  silently returned null/empty arrays. Added a real `blueprint` key to
  `config/scaffolder.php` and a `--preset` overlay. Switched commands
  to read via `ScaffolderConfig`.
- **B2**: `$VIEW_NAMESPACE$` was redefined inside
  `resolveAdditionalPlaceholders()`, overwriting the Laravel-standard
  `vendor/package` value with just the package kebab. Duplicate
  removed.
- **B3**: Three commands read `config('packager.packager.paths.packages')`,
  a double-namespaced key that doesn't exist. All replaced with
  `ScaffolderConfig::packagesPath()`.
- **B4**: Two competing placeholder conventions (`$DOLLAR$` vs
  `{{curly}}`) and three pairs of duplicate stubs ship in `stubs/`.
  The blueprint added in B1 picks the `$DOLLAR$` variant; the
  `{{curly}}` duplicates are left for a follow-up cleanup (out of
  scope here).

### Architectural rule going forward

**All scaffolder runtime config reads flow through
`Simtabi\Laranail\PackageScaffolder\Config\ScaffolderConfig`.** No
direct `config('scaffolder.…')` calls in command / service / support
code. The accessor:

- Lists every literal config key string in one file (no scattered
  typos).
- Has hard-coded defaults matching the shipped `config/scaffolder.php`
  so a missing/wiped key never returns null.
- Has typed return types — callers don't massage the result.
- Is read-only; mutate via `$app['config']->set(...)` in tests.

The same discipline applies to any future top-level config namespace
in the suite — package-specific accessor, single point of truth.

## Consequences

- **Wins:**
  - The scaffolder's default `packager:generate vendor/package` flow
    actually produces a working package skeleton (instead of zero
    files, or files at the application root).
  - User-supplied stubs migrated from the old `simtabi/lapackr`
    generator continue to render correctly under the new resolver,
    avoiding a "your stubs are stale, please rewrite them" migration
    burden.
  - The CRUD preset gives users the full lapackr resource scaffold
    when they want it, while the default skeleton stays minimal — no
    forced architectural opinion for users who don't want it.
  - Config-key bugs are no longer silent — `ScaffolderConfig` makes
    them compile-time errors via method-name typos that lint catches.
  - The `package-tools` test count rose from 430 → 434 (4 new HTTP
    controller tests); scaffolder rose from 8 → 25.

- **Costs:**
  - One new class (`ScaffolderConfig`) plus a Concerns trait
    (`HasProgressBar`) is now in the public surface; renaming or
    removing them is a breaking change.
  - Stub-resolution surface grew: the `$DOLLAR$` resolver now also
    knows about ~14 legacy aliases. The aliases are documented and
    covered by tests; removing them later requires a new ADR.

- **Migration**: the old directory at
  `/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools-old/`
  can be deleted once the smoke-test passes in a host Laravel app
  (see `.plans/package-tools-old-migration.md` §6 step 9). The
  deletion is non-destructive — every load-bearing piece has been
  migrated, dropped intentionally per this ADR, or fixed in place.

- **Reversibility**: every addition in this ADR is additive — no
  existing API was renamed or removed. Reverting means deleting the
  new files (HTTP controllers, ScaffolderConfig, CRUD stubs, git
  bootstrap action) and reverting the `PlaceholderResolver` /
  `GeneratePackageCommand` / `RemovePackageCommand` /
  `InstallPackageCommand` / `StubService` / `BlueprintService` /
  `PackageGitCommand` edits. The pre-existing-bug fixes (B1–B3)
  should NOT be reverted — they were silent defects.

## Alternatives considered

- **Migrate CRUD stubs as the default blueprint.** Rejected: the new
  scaffolder's design intent is a minimal skeleton that consumers
  flesh out themselves. Forcing every generated package to ship
  controllers / requests / resources contradicts that. The preset
  overlay gives both audiences what they need.
- **Add the `{{curly}}` syntax to PlaceholderResolver.** Rejected for
  this ADR: would extend the resolver's surface for stubs that aren't
  even wired into the blueprint. The cleaner fix is to standardise on
  `$DOLLAR$` and delete the `{{curly}}` duplicates in a follow-up
  cleanup.
- **Inject `Repository` into a `ScaffolderConfig` instance via DI**
  instead of static accessors. Rejected: every caller would have to
  request the singleton from the container, which doesn't help command
  classes that already accept too many constructor args. Static
  accessors are pure functions over `config()` — no state, no DI
  complexity, easy to mock by setting config keys in tests.

## References

- `.plans/package-tools-old-migration.md` — full inventory + step-by-step plan
- `package-tools/docs/adr/0009-attribute-discovery.md` — replaces lapackr's static service-provider boot ordering
- `package-tools/docs/adr/0011-deferred-trait-wiring.md` — six unwired traits noted in the migration plan §4.3
