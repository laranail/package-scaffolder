<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Tests\Integration;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Simtabi\Laranail\PackageScaffolder\Tests\TestCase;

final class GeneratePackageCommandTest extends TestCase
{
    private string $sandboxRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // Sandbox under the testbench app path so base_path() resolves
        // correctly and we don't litter the filesystem.
        $this->sandboxRoot = $this->app->basePath('packages');

        if (File::isDirectory($this->sandboxRoot)) {
            File::deleteDirectory($this->sandboxRoot);
        }

        // Make sure the scaffolder reads the real stubs dir from this repo
        // (not the host app's stubs/).
        $this->app['config']->set(
            'scaffolder.paths.stubs',
            realpath(__DIR__ . '/../../../stubs'),
        );
        $this->app['config']->set('scaffolder.paths.output', 'packages');
    }

    protected function tearDown(): void
    {
        if (isset($this->sandboxRoot) && File::isDirectory($this->sandboxRoot)) {
            File::deleteDirectory($this->sandboxRoot);
        }

        parent::tearDown();
    }

    public function test_default_blueprint_generates_a_non_empty_package(): void
    {
        // Regression for B1 — empty config keys caused this to silently
        // write zero files. After the fix, the default blueprint must
        // produce a working composer.json plus at least one src file.
        $exit = Artisan::call('packager:generate', [
            'vendor'  => 'acme',
            'package' => 'widget',
            '--force' => true,
        ]);

        self::assertSame(0, $exit, Artisan::output());

        $packageRoot = $this->sandboxRoot . '/acme/widget';
        self::assertDirectoryExists($packageRoot);
        self::assertFileExists($packageRoot . '/composer.json');
        self::assertFileExists($packageRoot . '/README.md');

        // The service-provider stub uses $CLASS_NAME$ in the filename, so
        // the resolver must have written it as Widget*.php.
        self::assertFileExists($packageRoot . '/src/Providers/WidgetServiceProvider.php');

        // composer.json placeholders must all be resolved.
        $composer = (string) File::get($packageRoot . '/composer.json');
        self::assertStringContainsString('"name": "acme/widget"', $composer);
        self::assertStringNotContainsString('$', preg_replace('/\$\d+/', '', $composer) ?? '');

        // The rendered file must be valid JSON.
        $decoded = json_decode($composer, true);
        self::assertIsArray($decoded, 'composer.json must parse as JSON.');

        // Service-provider FQCN must be well-formed (no `\\` segment from
        // backslash-escaping going wrong in the stub).
        $providers = $decoded['extra']['laravel']['providers'] ?? [];
        self::assertContains(
            'Acme\\Widget\\Providers\\WidgetServiceProvider',
            $providers,
            'Provider FQCN in composer.json is malformed (extra backslashes).',
        );

        // PSR-4 keys must end with exactly one backslash.
        $psr4 = $decoded['autoload']['psr-4'] ?? [];
        self::assertArrayHasKey('Acme\\Widget\\', $psr4);
        $psr4Dev = $decoded['autoload-dev']['psr-4'] ?? [];
        self::assertArrayHasKey('Acme\\Widget\\Tests\\', $psr4Dev);

        // Merged-in fields from the deprecated composer.json.stub.
        self::assertSame(
            'https://github.com/acme/widget',
            $decoded['homepage'] ?? null,
            'composer.stub should emit a github homepage URL.',
        );
        self::assertContains('acme', $decoded['keywords'] ?? []);
        self::assertContains('widget', $decoded['keywords'] ?? []);
        self::assertContains('helpers/helpers.php', $decoded['autoload']['files'] ?? []);
        self::assertArrayHasKey('test', $decoded['scripts'] ?? []);
    }

    public function test_unknown_preset_falls_back_to_base_blueprint_with_warning(): void
    {
        $exit = Artisan::call('packager:generate', [
            'vendor'   => 'acme',
            'package'  => 'widget',
            '--force'  => true,
            '--preset' => 'does-not-exist',
        ]);

        self::assertSame(0, $exit);
        self::assertStringContainsString(
            "Preset 'does-not-exist' not found",
            Artisan::output(),
        );

        // Base files still written.
        self::assertFileExists($this->sandboxRoot . '/acme/widget/composer.json');
    }

    public function test_crud_preset_lays_down_full_resource_scaffold(): void
    {
        $exit = Artisan::call('packager:generate', [
            'vendor'   => 'acme',
            'package'  => 'widgets',
            '--force'  => true,
            '--preset' => 'crud',
        ]);

        self::assertSame(0, $exit, Artisan::output());

        $root = $this->sandboxRoot . '/acme/widgets';

        // CRUD-specific files. $CLASS_NAME$ resolves to 'Widgets'
        // (StudlyCase of package name).
        $expected = [
            'src/Http/Controllers/WidgetsController.php',
            'src/Http/Controllers/Api/WidgetsApiController.php',
            'src/Http/Requests/CreateWidgetsRequest.php',
            'src/Http/Requests/UpdateWidgetsRequest.php',
            'src/Http/Requests/GetWidgetsRequest.php',
            'src/Http/Resources/WidgetsResource.php',
            'src/Repositories/Eloquent/WidgetsRepository.php',
            'src/Repositories/Interfaces/WidgetsInterface.php',
            'src/Providers/RouteServiceProvider.php',
            'database/seeders/DatabaseSeeder.php',
            'resources/views/create.blade.php',
            'resources/views/edit.blade.php',
        ];

        foreach ($expected as $relativePath) {
            self::assertFileExists($root . '/' . $relativePath, "CRUD preset missed: {$relativePath}");
        }

        // Controller must reference the package-tools WebController base.
        $controller = (string) File::get($root . '/src/Http/Controllers/WidgetsController.php');
        self::assertStringContainsString(
            'Simtabi\\Laranail\\PackageTools\\Http\\Controllers\\WebController',
            $controller,
        );

        // $MODEL_NAME$ must singularize to 'Widget' (not 'Widgets').
        self::assertStringContainsString('Widget $item', $controller);

        // Resource controllers' php file must have no unresolved $TOKEN$
        // placeholders left.
        self::assertDoesNotMatchRegularExpression(
            '/\$[A-Z_]+\$/',
            $controller,
            'WebController stub left placeholders unresolved.',
        );
    }

    public function test_demo_preset_lays_down_showcase_page(): void
    {
        $exit = Artisan::call('packager:generate', [
            'vendor'   => 'acme',
            'package'  => 'showcase',
            '--force'  => true,
            '--preset' => 'demo',
        ]);

        self::assertSame(0, $exit, Artisan::output());

        $root = $this->sandboxRoot . '/acme/showcase';

        $expected = [
            'routes/demo.php',
            'resources/views/demo.blade.php',
            'resources/views/layouts/app.blade.php',
            'resources/views/components/badge.blade.php',
            'resources/views/components/card.blade.php',
            'resources/views/components/code.blade.php',
            'resources/views/components/grid.blade.php',
            'resources/views/components/layout.blade.php',
            'resources/views/components/section.blade.php',
            'resources/lang/en/demo.php',
            'public/assets/css/styles.css',
            'public/assets/js/scripts.js',
        ];

        foreach ($expected as $relativePath) {
            self::assertFileExists(
                $root . '/' . $relativePath,
                "Demo preset missed: {$relativePath}",
            );
        }

        // The demo routes file must parse cleanly — regression for the
        // earlier fragment-style stub that lacked a <?php opening tag.
        $demoRoutes = (string) File::get($root . '/routes/demo.php');
        self::assertStringStartsWith('<?php', $demoRoutes, 'demo.php must open with <?php.');
        self::assertStringContainsString(
            'Acme\\Showcase\\Http\\Controllers\\ShowcaseController',
            $demoRoutes,
        );
    }
}
