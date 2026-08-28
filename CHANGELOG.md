# Changelog

All notable changes to `laranail/package-scaffolder` will be documented in this file.

## [Unreleased]

### Added

- **`ScaffolderConfig` accessor** (`src/Scaffolder/Config/`) — single typed entry point for every `config('scaffolder.…')` read. Hard-coded defaults match the shipped `config/scaffolder.php`; missing keys never return null. All commands/services refactored to use it.
- **CRUD preset** — `php artisan packager:generate vendor pkg --preset=crud` adds Web + Api controllers (extending `package-tools` HTTP bases), Create/Update/Get FormRequests, JsonResource, Eloquent repository + interface pair, RouteServiceProvider, DatabaseSeeder, edit/create Blade views.
- **Demo preset** — `--preset=demo` lays down a self-contained showcase page (Blade component library, layout, lang file, demo routes, sample compiled assets) so a fresh scaffold has something to render the moment it boots. Wires 12 stubs that previously shipped unused.
- **`packager:git init` and `packager:git bootstrap --url=…`** — first-publish workflow for freshly-scaffolded packages. `GitService::init()` is idempotent; `bootstrap()` shape-validates the remote URL before any filesystem mutation.
- **Legacy lapackr placeholder aliases** in `PlaceholderResolver` — `$LICENSE_TYPE$`, `$NAME_*$`, `$VENDOR_NAME_*$`, `$BLADE_VIEWS_SRC$` resolve to canonical values so stubs migrated from `simtabi/lapackr` keep working.
- **`{{curly}}` Mustache-style placeholder support** in `PlaceholderResolver::replace()` — 15 token aliases (`{{namespace}}`, `{{controller_name}}`, `{{package}}`, `{{laravel_version}}`, …). Mixed-syntax stubs render in a single pass. Non-breaking.
- **Phase-level progress bar** wired into `GeneratePackageCommand` via the package-tools `HasProgressBar` concern.
- **Blueprint** added to `config/scaffolder.php` — maps every shipped stub to a destination path with placeholder support. `packager:generate` walks it; the previously broken (silently empty) default flow now produces real packages.
- **ADR-0100** at `docs/adr/0100-lapackr-migration-closeout.md` captures the migration decisions.

### Changed

- `packager:install --version=` renamed to `--constraint=` — `--version` was reserved by Symfony Console and threw "An option named 'version' already exists." on every invocation.
- `composer.stub` modernised: `php ^8.3 || ^8.4`, `illuminate/support ^13.0`, `laranail/package-tools ^1.0@dev`, `pest ^3.0`, `phpunit ^11.0`, `orchestra/testbench ^11.0`. JSON-namespacing bug fixed (`Providers\\\\` → `Providers\\`) — generated `provider FQCN` now parses as valid PHP. `keywords`, `homepage`, `scripts`, and `autoload.files` blocks merged in from the deprecated `composer.json.stub`.
- `gitignore.stub` consolidated — IDE dirs, build outputs, tool caches, all env variants. Merged content from the deprecated `.gitignore.stub`.
- Blueprint emits `config/$PACKAGE_KEBAB$.php` (e.g. `config/widget.php`) instead of `config/config.php` to match the `ServiceProvider` stub's `mergeConfigFrom()` / `publishes()` paths and the standard Laravel `config('widget.x')` access pattern.
- `displayNextSteps()` prints a host-relative composer repository URL (`./packages/acme/widget`) instead of the malformed `.//abs/path` form.

### Fixed

- **`config('scaffolder.blueprint')`, `…paths.output`, `…paths.stubs`** — three commands read non-existent or wrongly-namespaced keys, causing `packager:generate` to silently produce zero files (or write to the application root). Now read via `ScaffolderConfig`.
- **Duplicate `$VIEW_NAMESPACE$`** definition in `PlaceholderResolver::resolveAdditionalPlaceholders()` overwrote the Laravel-standard `vendor/package` value with just the package kebab. Duplicate removed.
- **`config('packager.packager.paths.packages')`** — double-namespaced key in `Install`/`Remove` commands. Replaced with `ScaffolderConfig::packagesPath()`.
- **Dead `config('generator.template')` / `config('generator.stubs_path')`** reads in `BlueprintService` and `StubService`. Removed.
- **`stubsPath()` fallback** — used to resolve to `<host>/stubs/` (non-existent on a fresh host) instead of the package's bundled stubs. Now existence-checks the configured path and falls back to `bundledStubsPath()`.

### Removed

- `stubs/composer.json.stub`, `stubs/.gitignore.stub`, `stubs/phpunit.xml.stub` — orphan duplicates of `composer.stub`, `gitignore.stub`, `phpunit.stub`. Useful content merged in before deletion.
- `stubs/config/package-config.stub` — exact duplicate of `stubs/config/config.stub` (curly syntax, otherwise identical content).
- `stubs/src/Providers/PackageServiceProvider.stub` — misused the `Simtabi\Laranail\PackageTools\Package` class as if it were a `Package::register($this)`/`Package::boot($this)` runtime, which isn't the actual API. The canonical pattern (extending `PackageServiceProvider` and overriding `configurePackage()`) is documented in the `package-tools` README; the broken example is gone.
- Rewrote `stubs/routes/demo-routes.stub` — previously a code fragment with no `<?php` opening tag; now a complete routes file gated by middleware/group.

## [2.0.0] - 2024-11-30

### Added

#### Core Features
- **Configuration-Driven Architecture**: 100% configurable with zero hardcoded values
- **Pattern Resolution System**: Dynamic pattern resolution with `PatternResolver`
- **Auto-Detection**: Automatic project settings detection from `composer.json`
- **Service-Oriented Architecture**: 34 dedicated service classes
- **Generator Sub-Package**: Modular package generation toolkit

#### Services (34 Total)
- **Config Services** (5): ConfigService, ConfigFileResolver, ConfigMerger, ConfigValidator, PatternResolver
- **Asset Services** (4): AssetPublisher, AssetRegistry, AssetGroupResolver, AssetValidator
- **Component Services** (4): ComponentRegistry, ComponentNamespaceResolver, AnonymousComponentLoader, ComponentValidator
- **View Services** (3): ViewComposerRegistry, ViewComponentLoader, ViewValidator
- **Event Services** (2): EventRegistry, MiddlewareRegistry
- **Development Services** (4): TestPublisher, SecurityChecker, GitService, DependencyAnalyzer
- **Package Services** (4): PackageValidator, ComposerService, PackageAnalyzer, DependencyResolver
- **Utility Services** (4): ProgressIndicator, PathValidator, ConsoleHelper, plus ConfigDetector support class
- **Bug Hunter Services** (4): BugHunterService, NamespaceAnalyzer, MethodSignatureAnalyzer, CodeQualityAnalyzer

#### Package Concerns (22 New Traits)
- **Configuration**: HasGlobalConfigMerging, HasNestedConfigFiles, HasConfigManipulation, HasBatchResourceLoading
- **Components**: HasComponentNamespaces, HasEnhancedAnonymousComponents, HasVueComponents, HasSafeComponentRegistration
- **Assets**: HasAssetGroups, HasAssetCleanup, HasModuleAssets, HasVueAssets
- **Events**: HasEventSystem, HasEnhancedMiddleware
- **Views**: HasViewComposerRegistry, HasViewComponentLoader
- **Development**: HasTestPublishing, HasSecurityChecking, HasGitOperations
- **Advanced**: HasNestedLevels, HasProgressIndicators, HasComposerOperations

#### Commands
- `packager:security-check`: Security vulnerability scanning
- `packager:publish-tests`: Publish package tests
- `packager:git`: Git repository operations
- `packager:validate`: Package structure validation
- `packager:bug-hunt`: Comprehensive bug detection

#### Automation & CI/CD
- **Python Scripts**: run_tests.py, bug_hunter.py
- **Shell Scripts**: test.sh, validate_code.sh
- **GitHub Actions**: tests.yml, static-analysis.yml, security.yml
- **Pre-commit Hooks**: PHP syntax, PHPStan, PHP CS Fixer, Pest tests

#### Documentation (12 Files)
- README.md (comprehensive rewrite)
- ARCHITECTURE.md
- CONFIGURATION.md
- SERVICES.md
- TESTING.md
- CONTRIBUTING.md
- SECURITY.md
- CHANGELOG.md
- FAQ.md (planned)
- API.md (planned)
- MIGRATION.md (planned)
- BUG_HUNTING.md (planned)

### Changed
- **Removed ALL Hardcoded Values**: No more 'Tusente\\' or 'tusente-' hardcoding
- **Laravel Helper Standard**: Replaced native PHP functions with `File`, `Str`, `Arr` facades
- **PSR-12 Compliance**: All code follows PSR-12 standards
- **Strict Types**: `declare(strict_types=1)` everywhere
- **Type Declarations**: All methods have parameter and return type hints

### Removed
- **Examples Directory**: Removed 43 obsolete example files
- **Backward Compatibility**: Clean break from v1.x for better architecture
- **Hardcoded Prefixes**: All prefixes now configurable

### Fixed
- **Cross-Platform Paths**: Proper path resolution for Windows, Linux, macOS, WSL
- **Namespace Resolution**: Dynamic namespace building based on configuration
- **Asset Publishing**: Configurable tags and paths

### Security
- PHPStan level 8 compliance
- Psalm static analysis
- Automated security audits via `composer audit`
- GitHub Actions security workflow

## [1.x] - Previous Releases

See legacy documentation for v1.x changes.

---

## Upgrade Guide

### From 1.x to 2.0

**Breaking Changes:**

1. **Configuration Required**: Publish and configure `config/packager.php`
2. **Namespace Changes**: Update any hardcoded namespace references
3. **Service Injection**: Services now use constructor injection
4. **Method Signatures**: All methods have strict type declarations

**Migration Steps:**

```bash
# 1. Update composer.json
composer require laranail/package-scaffolder:^1.0

# 2. Publish configuration
php artisan vendor:publish --tag=packager-config

# 3. Update .env with your settings
PACKAGER_NAMESPACE=YourApp
PACKAGER_TAG_PREFIX=yourapp

# 4. Test your package
composer test
```

See `docs/MIGRATION.md` for detailed upgrade instructions.
