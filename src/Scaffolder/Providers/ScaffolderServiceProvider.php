<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Providers;

use Illuminate\Support\ServiceProvider;
use Simtabi\Laranail\PackageScaffolder\Services\StubService;
use Simtabi\Laranail\PackageScaffolder\Services\BlueprintService;
use Simtabi\Laranail\PackageScaffolder\Commands\PackageGitCommand;
use Simtabi\Laranail\PackageScaffolder\Services\PlaceholderService;
use Simtabi\Laranail\PackageScaffolder\Commands\ListPackagesCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\SetNamespaceCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\EnablePackageCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\PackageStatusCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\RemovePackageCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\DisablePackageCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\InstallPackageCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\PackageBugHuntCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\GeneratePackageCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\PackageValidateCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\UninstallPackageCommand;
use Simtabi\Laranail\PackageScaffolder\Services\PackageStructureService;
use Simtabi\Laranail\PackageScaffolder\Commands\PackagePublishTestsCommand;
use Simtabi\Laranail\PackageScaffolder\Commands\PackageSecurityCheckCommand;

/**
 * Scaffolder Service Provider
 *
 * Registers scaffolder services, commands, and configuration.
 */
class ScaffolderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../../config/scaffolder.php',
            'scaffolder',
        );

        $this->app->singleton(BlueprintService::class);
        $this->app->singleton(StubService::class);
        $this->app->singleton(PlaceholderService::class);
        $this->app->singleton(PackageStructureService::class, function ($app) {
            return new PackageStructureService(
                $app->make(StubService::class),
                $app->make(PlaceholderService::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../../config/scaffolder.php' => config_path('scaffolder.php'),
        ], 'packager-scaffolder-config');

        $this->publishes([
            __DIR__ . '/../../../stubs' => resource_path('stubs/packager'),
        ], 'packager-stubs');

        if ($this->app->runningInConsole()) {
            $this->commands([
                GeneratePackageCommand::class,
                InstallPackageCommand::class,
                UninstallPackageCommand::class,
                EnablePackageCommand::class,
                DisablePackageCommand::class,
                RemovePackageCommand::class,
                ListPackagesCommand::class,
                PackageStatusCommand::class,
                PackageValidateCommand::class,
                PackageBugHuntCommand::class,
                PackageSecurityCheckCommand::class,
                PackageGitCommand::class,
                PackagePublishTestsCommand::class,
                SetNamespaceCommand::class,
            ]);
        }
    }
}
