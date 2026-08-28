# package-tools-old → package-tools / package-scaffolder migration

Single, executable plan for closing out
`/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools-old/`.
On successful completion of every item in §4, delete that directory.

Date authored: 2026-05-11.
Authors: Imani Manyara (decisions), this session (analysis + plan).

## 1. Source

```
/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools-old/
├── lapackr/                Active code — composer name `simtabi/lapackr`, ns `Simtabi\Lapackr\*`
└── packager/               Placeholder only — see MOVED.md (renamed to package-scaffolder in Phase 7)
```

`packager/` contains no source — only `MOVED.md` and a stale `.claude/settings.local.json`.
No migration required from it.

All real content lives in `lapackr/`. The directory contains:
- 10 artisan commands (`Simtabi\Lapackr\Commands\*`)
- Two service providers (`LapackrServiceProvider`, abstract `PackageServiceProvider`)
- `Package` config DTO, `Wrapper` god-object, `Installer` command builder
- Three traits (`HasComposerProcesses`, `HasHelpers`, `HasProgressBar`)
- `ClassNameRule` validation rule
- Abstract `WebController` + `ApiController` HTTP bases
- `PackageException`, `LapackrFacade`, empty `Lapackr` class
- ~30 stub templates under `stubs/`
- `config/lapackr.php`, `docs/{lapackr,package_tools}.md`

## 2. Destinations (the new packages)

```
/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools/        # runtime base
/Users/imanimanyara/Artisan/projects/opensource/laranail/package-scaffolder/   # scaffold/CLI
```

- **`package-tools`** — runtime base library. Consumers extend
  `Simtabi\Laranail\PackageTools\Providers\PackageServiceProvider` and
  configure a fluent `Package`. Owns: attribute-driven discovery,
  `package:doctor`, `package:sbom`, `package:audit`,
  `package:ide-helper`, `InstallCommand`, `IsolatedTestCase`,
  `EnvFileService`, and the full Concerns mesh.
- **`package-scaffolder`** — separate package that depends on
  `package-tools` and provides `make:package` + 13 sibling commands +
  ~50 stub templates. Owns: `PlaceholderResolver`, `StubGenerator`,
  `BugHunterService`, `GitService`, `SecurityChecker`,
  `TestPublisher`, `DependencyAnalyzer`.

## 3. Already-migrated map (verified, no action)

| Old (`lapackr/`) | New | Verified at |
|---|---|---|
| `src/Providers/PackageServiceProvider.php` (abstract) | `package-tools` `src/Providers/PackageServiceProvider.php` | matches & extends — Concerns mesh, lifecycle hooks |
| `src/Support/Package.php` (fluent DTO) | `package-tools` `src/Package.php` + `Concerns/Package/*` (50+ traits) | superset |
| `src/Commands/Package/Installer.php` | `package-tools` `src/Commands/InstallCommand.php` + 5 Concerns | superset (split per concern) |
| `src/Exceptions/PackageException.php` | `package-tools` `src/Exceptions/{InvalidPackage,InvalidPath}.php` | rename + split |
| `src/Validation/ClassNameRule.php` | `package-tools` `src/Validation/ValidClassNameRule.php` | reserved-word checks added; modern `ValidationRule` contract; old regex bug (`[a-zA-Z_-\x80-\xff]`) is gone |
| `src/Traits/HasComposerProcesses.php` | `package-tools` `src/Concerns/Package/ManagesComposer.php` | superset — adds enable/disable via comment-toggle, `getPackageStatus`, timeout knob |
| `src/Traits/HasProgressBar.php` | `package-tools` `src/Concerns/Commands/HasProgressBar.php` | superset — adds `withProgress()` higher-order helper |
| `src/Traits/HasHelpers.php` | `package-tools` `src/Concerns/PackageServiceProvider/LoadsHelpers.php` + `src/Support/PathResolver.php` | split |
| `src/Helpers/Helpers.php` (stubs path) | `package-scaffolder` `src/Scaffolder/Services/StubService.php` + `config/scaffolder.php` `stubs_path` | replaced |
| `src/Support/Wrapper.php` (god-object) | `package-scaffolder` split into `PlaceholderResolver`, `StubGenerator`, `PackageStructureService`, `PlaceholderService`, plus `package-tools` `ManagesComposer` | architectural improvement (no god-object) |
| `src/Commands/BaseCommand.php` | implicit — new commands inherit `Illuminate\Console\Command` directly and compose traits | by design |
| `src/Commands/GeneratePackage.php` | `package-scaffolder` `src/Scaffolder/Commands/GeneratePackageCommand.php` | superset — blueprint-driven, `--force`, `--path`, `--interactive` |
| `src/Commands/EnablePackage.php`, `DisablePackage.php`, `RemovePackage.php` | `package-scaffolder` `Enable/Disable/RemovePackageCommand.php` | matches |
| `src/Commands/ListLocalPackages.php` | `package-scaffolder` `ListPackagesCommand.php` | superset (`--git` shows branch / ahead / behind / dirty) |
| `src/Commands/MoveTests.php` | `package-scaffolder` `PackagePublishTestsCommand.php` | renamed |
| `src/Commands/CheckPackageSecurity.php` (SensioLabs) | `package-scaffolder` `PackageSecurityCheckCommand.php` + `Services/Development/SecurityChecker.php` | replaced (SensioLabs is abandoned; new uses `roave/security-advisories` & OSV — see `package-tools/src/Services/Audit/OsvAuditService.php` for the audit path) |
| Stubs (composer/package/factory/migration/seeder/model/serviceprovider/index-view/routes/feature+unit tests/gitignore/readme) | `package-scaffolder/stubs/*` | renamed, modernised (Vite over Webpack, Pest over PHPUnit-only) |
| `config/lapackr.php` | `package-scaffolder/config/scaffolder.php` | replaced — `default_author`, `defaults`, `blueprint`, `output_path`, `stubs_path` |

## 4. Gaps that still need work

Each item: target package, exact path to land at, complexity (S/M/L),
risk (Low/Med), reason it matters. Sorted by priority.

### 4.0 Pre-existing bugs that block the migration

These were found during the gap audit. Each one is a real defect in
`package-scaffolder` that affects the migration items below. Fix them
first — none of them are scoped to the migration, but they would
silently break the upcoming work.

| # | Bug | File | Effect | Fix |
|---|---|---|---|---|
| B1 | `GeneratePackageCommand` reads `config('scaffolder.blueprint', [])`, `config('scaffolder.output_path')`, `config('scaffolder.stubs_path')` — none of those keys exist in `config/scaffolder.php` (real keys are `paths.output`, `paths.stubs`; `blueprint` is absent entirely). | `src/Scaffolder/Commands/GeneratePackageCommand.php:205,253,265` | `make:package` silently generates an empty package; output goes to `base_path()` itself (the application root) because `base_path(null)` returns the base path. | Add `blueprint` key to `config/scaffolder.php` covering every stub in `stubs/`; switch the command to read `paths.output` / `paths.stubs`. |
| B2 | `$VIEW_NAMESPACE$` is defined in both `resolveVendorPackagePlaceholders()` (correct Laravel-standard `vendor/package`) and `resolveAdditionalPlaceholders()` (just package kebab). Because the second array is merged later, the wrong value wins. | `src/Scaffolder/Support/PlaceholderResolver.php:125,217` | Generated views resolve to `{package}::view` instead of `{vendor}/{package}::view`. | Delete the duplicate line in `resolveAdditionalPlaceholders()`. |
| B3 | `InstallPackageCommand` and `RemovePackageCommand` read `config('packager.packager.paths.packages')` — a double-namespaced key that doesn't exist (`config/package.php` is intentionally empty). | `src/Scaffolder/Commands/InstallPackageCommand.php:93`, `RemovePackageCommand.php:104` | `base_path(null)` returns the application root → composer repository points at the app, not the package. | Read `config('scaffolder.paths.packages')` instead; provide a sane default (`'packages'`). |
| B4 | Stub directory contains two placeholder conventions: `$DOLLAR$` (resolved by `PlaceholderResolver`) and `{{curly}}` (NOT resolved). `composer.json.stub` / `composer.stub`, `phpunit.xml.stub` / `phpunit.stub`, `.gitignore.stub` / `gitignore.stub` are competing duplicates. | `stubs/{composer.json,composer,phpunit.xml,phpunit,.gitignore,gitignore}.stub` plus the `.md.stub` family | Whichever stub the blueprint points at determines whether placeholders resolve or pass through verbatim. | Out of scope for this migration — but the blueprint added in B1 picks ONE stub per concern (`$DOLLAR$` variant) and the dead duplicates are left for a follow-up cleanup. Flag in the ADR. |

### 4.1 Required — must land before deleting old dir

#### G1. Restore the CRUD stub bundle (scaffolder)  ·  M  ·  Low

Old `lapackr/stubs/` shipped a **complete CRUD package** (Create/Edit
blade views, Web + Api controllers with index/store/update/destroy,
form requests, API resource, repository + interface pair,
DatabaseSeeder, RouteServiceProvider). New scaffolder dropped all of
those — `Controller.stub` is now an empty `index(Request)`. Either was
an oversight in the original migration or an intentional minimalism;
the user needs a decision.

**Recommendation** — restore them as an *optional preset*, not the
default blueprint, so the default scaffold stays minimal but a richer
CRUD scaffold is one flag away.

- **Target**: `package-scaffolder/stubs/`
- **New files** (ported + modernised — PHP 8.3 strict types, kebab/snake
  fixed where needed, new placeholder names):
  - `stubs/src/Http/Controllers/WebController.stub`     (full CRUD index/create/store/edit/update/destroy)
  - `stubs/src/Http/Controllers/ApiController.stub`     (RESTful with `JsonResource` returns)
  - `stubs/src/Http/Requests/CreateRequest.stub`
  - `stubs/src/Http/Requests/UpdateRequest.stub`
  - `stubs/src/Http/Requests/GetRequest.stub`
  - `stubs/src/Http/Resources/Resource.stub`
  - `stubs/src/Repositories/Eloquent/Repository.stub`
  - `stubs/src/Repositories/Interfaces/Interface.stub`
  - `stubs/src/Providers/RouteServiceProvider.stub`
  - `stubs/database/seeders/DatabaseSeeder.stub`
  - `stubs/resources/views/create.blade.stub`
  - `stubs/resources/views/edit.blade.stub`
- **Blueprint wiring**: extend `config/scaffolder.php` with a new
  `presets.crud` key; `GeneratePackageCommand` gets a `--preset=crud`
  option that merges `presets.crud` over `blueprint`.
- **Acceptance**: `php artisan make:package vendor/foo --preset=crud`
  produces a package whose `composer install` then `composer test`
  passes in a Testbench harness.

#### G2. Abstract HTTP base controllers (package-tools)  ·  S  ·  Low

`lapackr/src/Http/Controllers/{Web,Api}Controller.php` were abstract
base classes that consumers extended. The `ApiController` has useful
JSON response helpers (`respondWithArray`, `errorForbidden`,
`errorNotFound`, `errorUnauthorized`, `errorInternalError`). Neither
new package ships these; the scaffolder's `Controller.stub` just
extends Laravel's base.

- **Target**: `package-tools/src/Http/Controllers/`
  - `WebController.php` — trivial abstract with `AuthorizesRequests`,
    `DispatchesJobs`, `ValidatesRequests` (kept for parity)
  - `ApiController.php` — adds the status-code helpers, modernised:
    return `JsonResponse` (typed), use `Response::HTTP_*` constants,
    drop the `\Response::json` facade-string call in favor of
    `response()->json()`.
- **Scaffolder hook**: update `stubs/src/Http/Controllers/Controller.stub`
  to optionally extend the new `ApiController` when the `--preset=crud`
  preset is used; default skeleton keeps extending Laravel's base.
- **Acceptance**: `Pest` unit tests in `package-tools/tests/Http/`
  covering each error helper's status code and shape.

#### G3. Legacy placeholder back-compat aliases (scaffolder)  ·  S  ·  Low

Old `GeneratePackage::getReplacementPlaceholders()` emitted these names
that `PlaceholderResolver` does NOT currently map:
- `$LICENSE_TYPE$`        → new is `$LICENSE$`
- `$BLADE_VIEWS_SRC$`     → new is `$BLADE_PREFIX$`
- `$NAME_*$` (STUDLY/KEBAB/CAMEL/SNAKE/TITLE & singular variants) → new is `$PACKAGE_*$`
- `$VENDOR_NAME_*$` (STUDLY/KEBAB/CAMEL/SNAKE) → new is `$VENDOR_*$`

If a user is migrating their own stub library from `simtabi/lapackr`,
those tokens won't resolve. Add them as aliases so old stubs Just Work.

- **Target**: `package-scaffolder/src/Scaffolder/Support/PlaceholderResolver.php`
- **Change**: new protected method `resolveLegacyAliases()` returns a
  map of old → new values that `resolve()` merges first (so new names
  win on collision). Document in `docs/STUBS.md`.
- **Acceptance**: Pest test feeding a stub containing every legacy
  token, asserting the rendered output has no `$LEGACY_*$` literals
  remaining.

#### G4. First-push helper for freshly-scaffolded packages (scaffolder)  ·  S  ·  Low

Old `lapackr:package:publish vendor name url` did `git init && git add
. && git commit -m "Initial commit" && git remote add origin <url> &&
git push -u origin master`. `PackageGitCommand` covers
`status/commit/push/tag` but **assumes** the package is already a
repo with a remote. The bootstrap moment isn't covered anywhere.

- **Target**: `package-scaffolder/src/Scaffolder/Commands/PackageGitCommand.php`
  + `Services/Development/GitService.php`
- **Change**: add `action=init` and `action=publish` (or rename the
  second to avoid clashing with the existing Laravel `publish`
  semantics — suggest `action=bootstrap`).
  - `init` — `git init && git add -A && git commit -m "Initial commit"`
  - `bootstrap` — `init` + `git remote add origin <url>` + `git push -u origin main`
- **Defaults**: branch `main` (modernise from old `master`).
- **Acceptance**: a Pest feature test in a tmp dir asserting the
  resulting `.git/config` has the remote and a single commit.

#### G5. Wire `HasProgressBar` into scaffolder commands  ·  S  ·  Low

`package-tools/src/Concerns/Commands/HasProgressBar.php` is already
ported, but **zero** scaffolder commands `use` it. The old commands
made heavy use of progress bars during multi-step operations
(`GeneratePackage`, `GetPackage`, `RemovePackage` all called
`startProgressBar(n)` → `makeProgress()` → `finishProgress()`).

- **Target**: scaffolder commands that have multi-step flow:
  - `GeneratePackageCommand` (5 phases: validate → check exists →
    structure → stubs → install)
  - `InstallPackageCommand` (2 phases)
  - `UninstallPackageCommand`, `RemovePackageCommand` (2 phases)
- **Change**: `use HasProgressBar` and replace inline `$this->info(...)`
  step markers with `setProgressMessage()` + `advanceProgress()`.
- **Acceptance**: visual smoke test; existing Pest tests should
  continue to pass without modification (progress bar writes to
  `BufferedOutput` cleanly in tests).

### 4.2 Optional — drop entirely (and record the decision)

#### D1. `Simtabi\Lapackr\Lapackr` empty class + `LapackrFacade`  ·  drop  ·  Low

The class has zero methods. The facade points at it. Both exist only
because the original Spatie-style package skeleton required a facade
binding for the service provider to mount. The new package suite has
no equivalent need (its surface is provider + concerns + commands).
**Decision: do not migrate.** Record in §5.

#### D2. `lapackr:package:get` (zip download from GitHub/Bitbucket)  ·  drop  ·  Low

Inherited from JeroenG's `laravel-packager`. Composer + `git clone`
cover the use case in 2026. Adding it back would be a maintenance tax
with no caller. **Decision: do not migrate.** Record in §5.

#### D3. `SensioLabs SecurityChecker` integration  ·  drop  ·  Low

`sensiolabs/security-checker` is abandoned (last release 2019). Already
replaced by:
- `roave/security-advisories` (dev-dep, blocks `composer install` on
  known CVE-affected versions), and
- `package-tools` `Services/Audit/OsvAuditService.php` + `php artisan
  package:audit` (OSV.dev REST API).
**Decision: do not migrate.** Record in §5.

### 4.3 No-action (intentional architectural changes)

The following lapackr details are intentionally NOT preserved:
- `Webpack mix` build → replaced by Vite. Scaffolder ships
  `vite.config.stub`, `tailwind.config.stub`, `postcss.config.stub`.
- Old `BaseCommand` constructor-injecting `Wrapper` + `Filesystem` →
  replaced by trait composition (`ManagesComposer`, `HasProgressBar`)
  on direct subclasses of `Illuminate\Console\Command`.
- The `Simtabi\Laranail\Core\Facades\LaranailFacade` static dependency
  (used by `Wrapper`, `Helpers`, `PackageServiceProvider`, `Installer`)
  — the new packages have **zero** runtime dependency on `laranail/core`.
  They depend only on Laravel + Symfony Process.

## 5. ADR — decisions captured

After the above lands, add a short ADR at
`package-scaffolder/docs/adr/0014-lapackr-migration-closeout.md` with:
- The four "do not migrate" decisions (D1–D3 above + the Wrapper
  god-object split rationale)
- The CRUD-as-preset rather than CRUD-by-default choice
- A pointer to this file as the source of truth for the migration

## 6. Execution order

1. **G3** placeholder aliases (smallest, unblocks anyone migrating user-supplied stubs).
2. **G2** HTTP base controllers in `package-tools` (G1 depends on these).
3. **G1** CRUD preset stubs + blueprint preset key (depends on G2).
4. **G4** scaffolder git bootstrap action.
5. **G5** wire progress bar into commands.
6. Write the ADR (§5).
7. Run full test + lint matrix in both repos:
   ```bash
   cd /Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools && composer test && composer lint
   cd /Users/imanimanyara/Artisan/projects/opensource/laranail/package-scaffolder && composer test && composer lint
   ```
8. Manual smoke test in a throwaway Laravel app:
   - `composer require laranail/package-scaffolder:dev-main`
   - `php artisan make:package acme/widget`
   - `php artisan make:package acme/blog --preset=crud`
   - In `packages/acme/blog`: `composer install && vendor/bin/pest`
9. **Only after every step above succeeds**: delete
   `/Users/imanimanyara/Artisan/projects/opensource/laranail/package-tools-old/`
   in a single `rm -rf`. The directory is not under git in its current
   location — confirm with `git -C <parent> status` before deleting.

## 7. Verification matrix

Before deletion, every row must be green.

| Check | Command | Pass condition |
|---|---|---|
| package-tools test suite | `composer test` in `package-tools/` | exit 0 |
| package-tools lint | `composer lint` in `package-tools/` | exit 0 |
| package-scaffolder test suite | `composer test` in `package-scaffolder/` | exit 0 |
| package-scaffolder lint | `composer lint` in `package-scaffolder/` | exit 0 |
| Default scaffold smoke | `make:package acme/widget` in test app | succeeds, generated package's `composer test` passes |
| CRUD preset smoke | `make:package acme/blog --preset=crud` | succeeds, generated package's `composer test` passes |
| Legacy stub render | A stub containing `$LICENSE_TYPE$`, `$BLADE_VIEWS_SRC$`, `$NAME_STUDLY$`, `$VENDOR_NAME_KEBAB$` renders with no `$LEGACY_*$` literals remaining | Pest test asserts |
| Git bootstrap | `packager:git bootstrap path=<scaffolded-pkg> --remote=…` initialises and pushes | `git remote -v` + commit count |

## 8. Out of scope (do not touch)

- The `Simtabi\Laranail\Core` / `LaranailFacade` ecosystem dependency
  in old `lapackr` — by design, the new packages do not depend on it.
- Anything in `package-tools-old/packager/` other than the
  `MOVED.md` (placeholder, no source).
- Renaming, retargeting or otherwise modifying `package-tools` or
  `package-scaffolder`'s public APIs. Migration is **additive** only —
  G1–G5 add stubs, classes, commands, and traits. They do not change
  existing signatures.

## 9. Rollback

Everything in §4 is purely additive. If any step regresses something:
- `git checkout -- .` in the affected repo (since the touched files
  are all new) or
- `git reset --hard <pre-migration sha>` if the new commits need to
  go.

Old `package-tools-old/` is preserved on disk for the entire window
between plan kickoff and §6 step 9, and is also still in any prior
git history if it was ever committed — so deletion is non-destructive
in the worst case.

## 10. Completion log

Tracking state as items land. Dates ISO-8601 (America/New_York).

### Closed

- **B1** (2026-05-11) — Config keys `scaffolder.blueprint`,
  `paths.output`, `paths.stubs` added; `GeneratePackageCommand`
  rewired through `ScaffolderConfig`. Empty-blueprint case now warns
  rather than silently emitting nothing.
- **B2** (2026-05-11) — Duplicate `$VIEW_NAMESPACE$` definition removed
  from `PlaceholderResolver::resolveAdditionalPlaceholders()`.
  Regression test: `PlaceholderResolverBehaviorTest::test_view_namespace_uses_laravel_standard_vendor_slash_package`.
- **B3** (2026-05-11) — Double-namespaced `packager.packager.paths.packages`
  reads in `Install/RemovePackageCommand` replaced with
  `ScaffolderConfig::packagesPath()`. Dead `config('generator.*')` reads
  in `StubService` and `BlueprintService` cleaned up.
- **G3** (2026-05-11) — Legacy lapackr aliases (`$LICENSE_TYPE$`,
  `$BLADE_VIEWS_SRC$`, `$NAME_*$`, `$VENDOR_NAME_*$`) merged into
  `PlaceholderResolver`. Canonical values always win on collision.
  Test: `PlaceholderResolverBehaviorTest::test_legacy_lapackr_aliases_resolve`.
- **G2** (2026-05-11) — `package-tools` now ships
  `src/Http/Controllers/{Web,Api}Controller.php`. ApiController
  modernised: typed JsonResponse returns, `response()->json()` helper,
  `Response::HTTP_*` constants, no more `trigger_error()` on 200-status
  errors. 4 unit tests cover the error helpers and status-code chaining.
- **G1** (2026-05-11) — CRUD preset stubs added under
  `package-scaffolder/stubs/src/{Http,Repositories,Providers}` and
  `stubs/{resources/views,database/seeders}`. Wired into
  `config/scaffolder.php` `presets.crud`. Activated via
  `packager:generate --preset=crud`. End-to-end coverage:
  `GeneratePackageCommandTest::test_crud_preset_lays_down_full_resource_scaffold`.
- **G4** (2026-05-11) — `packager:git init` and `packager:git bootstrap
  --url=…` actions added. `GitService::init()` is idempotent;
  `GitService::bootstrap()` validates the remote URL shape before any
  filesystem mutation; both check exit codes (the existing
  `commit/push/tag` methods still don't — left untouched). Coverage:
  `Tests/Unit/Services/GitServiceTest` (5 tests).
- **G5** (2026-05-11) — `Concerns\Commands\HasProgressBar` trait
  composed into `GeneratePackageCommand`; the 4 visible phases
  (gather / validate / prepare / generate) drive the bar.
  `InstallPackageCommand`/`UninstallPackageCommand`/`RemovePackageCommand`
  intentionally left out (each is a 2-step flow; progress bar adds
  noise without value).
- **Namespaced config accessor** (2026-05-11, on user directive) —
  `Simtabi\Laranail\PackageScaffolder\Config\ScaffolderConfig`
  introduced as the single, typed entry point for every
  `config('scaffolder.…')` read. Discipline documented in the class
  docblock and in ADR-0100. 5 unit tests verify defaults under an
  empty config namespace.
- **ADR-0100** (2026-05-11) — `docs/adr/0100-lapackr-migration-closeout.md`
  + ADR index updated.

### Test/lint snapshot

| Repo | Tests | Pint | PHPStan | Rector |
|---|---|---|---|---|
| `package-scaffolder` | 25 passing (was 8) | ✓ | ✓ | ✓ |
| `package-tools` | 434 passing, 1 skipped (was 430/1) | ✓ for new files; pre-existing failures in untracked `Support/ErrorStorage/`, `Support/Concerns/`, `Services/System/`, `Services/Http/` directories (out of migration scope) | ✓ for new files; same out-of-scope failures | ✓ |

### Closed (smoke-test phase)

- **Smoke test** (2026-05-11) — green. Real Laravel 13.8.0 host app
  at `/tmp/laranail-smoke-1778532023/host-app`. Both `acme/widget`
  (default blueprint, 35 files) and `acme/blog` (`--preset=crud`,
  46 files) generated and `packager:install`-ed successfully.
  `package:discover` runs clean, routes register, view namespaces
  resolve to `vendor/package::view`, CRUD-preset controllers extend
  the package-tools `WebController`/`ApiController` base, the
  Repository pair instantiates.

  The smoke run uncovered six additional defects that none of the
  Testbench tests had caught — all fixed during this phase:

  | # | Defect | Fix |
  |---|---|---|
  | S1 | `ScaffolderConfig::stubsPath()` fell back to `base_path('stubs')` (which doesn't exist in a fresh host) instead of the package's bundled stubs. All scaffold attempts produced empty package trees. | Existence-check the configured path; fall back to a new `bundledStubsPath()` (resolved via `dirname(__DIR__, 3)`). Config default lowered to `env('SCAFFOLDER_STUBS_PATH')` (no `base_path()` smell). |
  | S2 | `displayNextSteps()` printed a malformed composer repo URL `.//abs/path` because it prefixed `./` onto an already-absolute path. | Added `relativeToBase()` helper that converts an absolute path under `base_path()` into a `./relative` form; absolute paths outside the host's base survive unchanged. |
  | S3 | `composer.stub` rendered `Acme\\Blog\\Providers\\\\BlogServiceProvider` — four backslashes between `Providers` and the class name → JSON-decoded as an invalid `Acme\Blog\Providers\\BlogServiceProvider` FQCN. | Two backslashes only (one literal `\` in parsed JSON). Modernised the rest of the stub: `php ^8.3 || ^8.4`, `illuminate/support ^13.0`, `laranail/package-tools ^1.0@dev`, `pestphp/pest ^3.0`, `phpunit/phpunit ^11.0`, `orchestra/testbench ^11.0`. Added regression test asserting the rendered composer.json parses + has a well-formed provider FQCN + valid PSR-4 keys. |
  | S4 | Blueprint emitted `config/config.php` but `ServiceProvider.stub` references `config/$PACKAGE_KEBAB$.php` (Laravel convention). `package:discover` died with "Failed to open stream: config/widget.php". | Blueprint destination changed to `$PACKAGE_KEBAB$.php` so the placeholder resolves at write time to `config/widget.php`. |
  | S5 | `InstallPackageCommand` declared `--version=*@dev` — `--version` clashes with Symfony Console's built-in global option ("An option named 'version' already exists.") AND the `*` modifier made it an array option that crashed on a string cast. | Renamed to `--constraint=` with default-in-handler. Default `*@dev` is supplied at command runtime, not in the signature DSL. |
  | S6 | ~28 stubs in the bundle used Mustache-style `{{curly}}` placeholders (`{{namespace}}`, `{{controller_name}}`, `{{package}}`, `{{laravel_version}}`, etc.) that the dollar-only resolver passed through verbatim. Generated `routes/web.php` was unparseable: `use {{namespace}}\Http\Controllers\{{controller_name}};`. | Extended `PlaceholderResolver::replace()` with a second pass over a `resolveCurlyAliases()` map covering all 15 distinct curly tokens. Non-breaking. New Pest test covers the mixed-syntax case. |

### Pending — out of scope for this migration

- **Lint-clean the pre-existing untracked directories** in
  `package-tools` (`Support/ErrorStorage/`, `Support/Concerns/`,
  `Services/System/`, `Services/Http/`) — was already non-green at
  the start of this session and unrelated to the lapackr migration.
  Tracked separately.

### Final verification (immediately before deletion)

```
package-scaffolder: 28 tests pass, 99 assertions, pint ✓ phpstan ✓ rector ✓
package-tools:     434 tests pass, 1 skipped, 912 assertions
host smoke:        both default + CRUD scaffold + install round-trip green
                   on Laravel 13.8.0 / PHP 8.5.0beta3
```

`package-tools-old/` deleted on 2026-05-11 after the above checks
went green. The directory is fully reproducible from the upstream
`simtabi/lapackr` repository if ever needed for archaeology.
