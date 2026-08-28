<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Config;

/**
 * ScaffolderConfig — single, namespaced accessor for every value the
 * scaffolder reads out of config().
 *
 * Why this exists:
 *
 *   Direct `config('scaffolder.x.y.z')` calls scattered through the
 *   codebase have historically caused silent failures when a key was
 *   typoed or renamed (e.g. config('scaffolder.blueprint') silently
 *   returned [], config('packager.packager.paths.packages') silently
 *   returned null). Every reader funnels through here so every literal
 *   key string lives in exactly one file. Renames touch one place;
 *   missing keys fall back to documented defaults, not null.
 *
 * Discipline:
 *
 *   - The only `config('scaffolder.…')` reads in the codebase belong here.
 *   - Every getter has a hard-coded fallback matching the shipped
 *     `config/scaffolder.php`. The file may diverge; the accessor stays
 *     authoritative for runtime defaults.
 *   - Methods return concrete types (string, array, bool) — callers do
 *     not need to massage the result.
 *   - No setter methods. Mutate via Laravel's config repo
 *     (`$app['config']->set('scaffolder.x', …)`) in tests — this
 *     accessor only reads.
 */
final class ScaffolderConfig
{
    /** Top-level config namespace owned by this package. */
    public const NAMESPACE = 'scaffolder';

    private const KEY_PATHS_OUTPUT = self::NAMESPACE . '.paths.output';

    private const KEY_PATHS_PACKAGES = self::NAMESPACE . '.paths.packages';

    private const KEY_PATHS_STUBS = self::NAMESPACE . '.paths.stubs';

    private const KEY_DEFAULT_AUTHOR = self::NAMESPACE . '.default_author';

    private const KEY_DEFAULTS = self::NAMESPACE . '.defaults';

    private const KEY_BLUEPRINT = self::NAMESPACE . '.blueprint';

    private const KEY_PRESETS = self::NAMESPACE . '.presets';

    /** Default relative path inside the host app for generated packages. */
    public static function outputPath(): string
    {
        return (string) config(self::KEY_PATHS_OUTPUT, 'packages');
    }

    /** Default relative path inside the host app for installed packages. */
    public static function packagesPath(): string
    {
        return (string) config(self::KEY_PATHS_PACKAGES, 'packages');
    }

    /**
     * Absolute path to the stubs directory the scaffolder reads from.
     *
     * Resolution order:
     *   1. Explicit config value (env SCAFFOLDER_STUBS_PATH or published
     *      `scaffolder.paths.stubs`) — used only if the directory exists.
     *   2. The package's own bundled `stubs/` directory.
     *
     * The earlier implementation returned the config value unconditionally
     * and fell back to `base_path('stubs')`. In a fresh Laravel host that
     * `base_path('stubs')` directory doesn't exist, so every scaffold call
     * silently failed to locate stubs. Existence check + bundled fallback
     * makes the default-install case "just work".
     */
    public static function stubsPath(): string
    {
        $value = config(self::KEY_PATHS_STUBS);

        if (is_string($value) && $value !== '' && is_dir($value)) {
            return $value;
        }

        return self::bundledStubsPath();
    }

    /**
     * Absolute path to the `stubs/` directory shipped inside this package.
     *
     * Resolved relative to this class file: from
     * `<root>/src/Scaffolder/Config/ScaffolderConfig.php`, `dirname(__DIR__, 3)`
     * climbs back to `<root>`, then we append `/stubs`. Survives the
     * Composer-installed layout (`vendor/laranail/package-scaffolder/…`)
     * because the relative shape is identical.
     */
    public static function bundledStubsPath(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'stubs';
    }

    /**
     * Author block used to backfill $AUTHOR_*$ placeholders when
     * interactive mode didn't gather one.
     *
     * @return array{name?: string, email?: string, homepage?: string, role?: string}
     */
    public static function defaultAuthor(): array
    {
        return (array) config(self::KEY_DEFAULT_AUTHOR, []);
    }

    /**
     * General defaults (license, description, …) merged into the
     * resolver's additional-data block.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return (array) config(self::KEY_DEFAULTS, []);
    }

    /**
     * The default blueprint — map of category → (destination → stub).
     *
     * @return array<string, array<string, ?string>>
     */
    public static function blueprint(): array
    {
        return (array) config(self::KEY_BLUEPRINT, []);
    }

    /**
     * Named preset overlay; empty array when the preset is not defined.
     *
     * @return array<string, array<string, ?string>>
     */
    public static function preset(string $name): array
    {
        $name = trim($name);

        if ($name === '') {
            return [];
        }

        return (array) config(self::KEY_PRESETS . '.' . $name, []);
    }
}
