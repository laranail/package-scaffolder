<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Tests\Unit\Config;

use Simtabi\Laranail\PackageScaffolder\Tests\TestCase;
use Simtabi\Laranail\PackageScaffolder\Config\ScaffolderConfig;

final class ScaffolderConfigTest extends TestCase
{
    public function test_namespace_constant_is_scaffolder(): void
    {
        self::assertSame('scaffolder', ScaffolderConfig::NAMESPACE);
    }

    public function test_defaults_when_config_is_empty(): void
    {
        // Wipe the whole namespace and confirm hard-coded fallbacks kick in.
        // This protects us from the old "silent empty string / null" bugs.
        $this->app['config']->set('scaffolder', []);

        self::assertSame('packages', ScaffolderConfig::outputPath());
        self::assertSame('packages', ScaffolderConfig::packagesPath());
        self::assertNotSame('', ScaffolderConfig::stubsPath(), 'stubsPath() must never return an empty string.');
        self::assertSame([], ScaffolderConfig::defaultAuthor());
        self::assertSame([], ScaffolderConfig::defaults());
        self::assertSame([], ScaffolderConfig::blueprint());
        self::assertSame([], ScaffolderConfig::preset('crud'));
    }

    public function test_preset_returns_named_overlay(): void
    {
        $this->app['config']->set('scaffolder.presets.crud', [
            'src' => ['Foo.php' => 'Foo.stub'],
        ]);

        $preset = ScaffolderConfig::preset('crud');

        self::assertArrayHasKey('src', $preset);
    }

    public function test_preset_empty_name_returns_empty_array_without_polluting_config_root(): void
    {
        // Guard rail: passing '' must NOT resolve to the entire presets map.
        $this->app['config']->set('scaffolder.presets', ['crud' => ['x' => 'y']]);

        self::assertSame([], ScaffolderConfig::preset(''));
    }

    public function test_shipped_config_defaults_are_consistent(): void
    {
        // The factory config bundled with the package must round-trip
        // through the accessor cleanly. Catches regressions where someone
        // renames a key in config/scaffolder.php without updating the
        // accessor (or vice versa).
        self::assertNotEmpty(ScaffolderConfig::blueprint(), 'Default blueprint must be present.');
        self::assertArrayHasKey('root', ScaffolderConfig::blueprint());
        self::assertNotEmpty(ScaffolderConfig::preset('crud'), 'CRUD preset must be present.');
    }

    public function test_stubs_path_falls_back_to_bundled_when_config_target_missing(): void
    {
        // Regression: a fresh Laravel host's `base_path('stubs')` doesn't
        // exist, but config('scaffolder.paths.stubs') used to be set to
        // that non-existent path at config-load. stubsPath() must check
        // is_dir() and fall back to the package's own bundled stubs/.
        $this->app['config']->set('scaffolder.paths.stubs', '/this/path/does/not/exist');

        $resolved = ScaffolderConfig::stubsPath();

        self::assertSame(ScaffolderConfig::bundledStubsPath(), $resolved);
        self::assertDirectoryExists($resolved, 'Bundled stubs directory must exist.');
        self::assertFileExists($resolved . '/composer.stub', 'Bundled stubs must contain a composer.stub.');
    }

    public function test_stubs_path_respects_explicit_existing_directory(): void
    {
        // When the operator points scaffolder.paths.stubs at a real
        // directory, the accessor must return that path verbatim.
        $tmp = sys_get_temp_dir() . '/scaffolder-stub-override-' . bin2hex(random_bytes(4));
        mkdir($tmp, 0o755, true);

        try {
            $this->app['config']->set('scaffolder.paths.stubs', $tmp);
            self::assertSame($tmp, ScaffolderConfig::stubsPath());
        } finally {
            rmdir($tmp);
        }
    }
}
