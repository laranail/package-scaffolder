<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Composer;
use Symfony\Component\Finder\Finder;
use Illuminate\Filesystem\Filesystem;

/**
 * SetNamespaceCommand — rename the application's root namespace.
 *
 * Replaces the current root namespace (typically `App`) across the app
 * directory, bootstrap/app.php, common config files (app, auth, services),
 * composer.json (PSR-4 autoload), and database/factories.
 */
class SetNamespaceCommand extends Command
{
    protected $signature = 'packager:set-namespace
                            {name : The desired namespace (e.g. Acme\\Widget)}
                            {--no-dump : Skip composer dump-autoload after rewriting}
                            {--no-clear : Skip optimize:clear after rewriting}';

    protected $description = "Rename the application's root namespace across app/, bootstrap, config, composer.json, and factories";

    protected string $currentRoot = '';

    public function __construct(
        protected Composer $composer,
        protected Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->currentRoot = trim($this->laravel->getNamespace(), '\\');
        $newNamespace = trim((string) $this->argument('name'), '\\');

        if ($newNamespace === '') {
            $this->error('A target namespace is required.');

            return self::FAILURE;
        }

        if ($newNamespace === $this->currentRoot) {
            $this->info("Namespace is already set to {$newNamespace} — nothing to do.");

            return self::SUCCESS;
        }

        $this->info("Renaming namespace: {$this->currentRoot} -> {$newNamespace}");

        $this->setAppDirectoryNamespace($newNamespace);
        $this->setBootstrapNamespaces($newNamespace);
        $this->setConfigNamespaces($newNamespace);
        $this->setComposerNamespace($newNamespace);
        $this->setDatabaseFactoryNamespaces($newNamespace);

        if (! $this->option('no-dump')) {
            $this->composer->dumpAutoloads();
        }

        if (! $this->option('no-clear')) {
            $this->call('optimize:clear');
        }

        $this->info('Application namespace set!');

        return self::SUCCESS;
    }

    protected function setAppDirectoryNamespace(string $newNamespace): void
    {
        $appPath = $this->laravel['path'];

        if (! is_dir($appPath)) {
            return;
        }

        $files = Finder::create()
            ->in($appPath)
            ->contains($this->currentRoot)
            ->name('*.php');

        foreach ($files as $file) {
            $this->replaceNamespace($file->getRealPath(), $newNamespace);
        }
    }

    protected function replaceNamespace(string $path, string $newNamespace): void
    {
        $this->replaceIn(
            $path,
            ['namespace ' . $this->currentRoot . ';', $this->currentRoot . '\\'],
            ['namespace ' . $newNamespace . ';', $newNamespace . '\\'],
        );
    }

    protected function setBootstrapNamespaces(string $newNamespace): void
    {
        $this->replaceIn(
            $this->laravel->bootstrapPath() . '/app.php',
            [
                $this->currentRoot . '\\Http',
                $this->currentRoot . '\\Console',
                $this->currentRoot . '\\Exceptions',
            ],
            [
                $newNamespace . '\\Http',
                $newNamespace . '\\Console',
                $newNamespace . '\\Exceptions',
            ],
        );
    }

    protected function setConfigNamespaces(string $newNamespace): void
    {
        $this->replaceIn(
            $this->getConfigPath('app'),
            [$this->currentRoot . '\\Providers', $this->currentRoot . '\\Http\\Controllers\\'],
            [$newNamespace . '\\Providers', $newNamespace . '\\Http\\Controllers\\'],
        );
        $this->replaceIn($this->getConfigPath('auth'), $this->currentRoot . '\\User', $newNamespace . '\\User');
        $this->replaceIn($this->getConfigPath('services'), $this->currentRoot . '\\User', $newNamespace . '\\User');
    }

    protected function setComposerNamespace(string $newNamespace): void
    {
        $this->replaceIn(
            base_path('composer.json'),
            str_replace('\\', '\\\\', $this->currentRoot) . '\\\\',
            str_replace('\\', '\\\\', $newNamespace) . '\\\\',
        );
    }

    protected function setDatabaseFactoryNamespaces(string $newNamespace): void
    {
        $factoriesPath = database_path('factories');

        if (! is_dir($factoriesPath)) {
            return;
        }

        $files = Finder::create()
            ->in($factoriesPath)
            ->contains($this->currentRoot)
            ->name('*.php');

        foreach ($files as $file) {
            $this->replaceIn($file->getRealPath(), $this->currentRoot, $newNamespace);
        }
    }

    /**
     * @param string|array<int, string> $search
     * @param string|array<int, string> $replace
     */
    protected function replaceIn(string $path, string|array $search, string|array $replace): void
    {
        if ($this->files->exists($path)) {
            $this->files->put($path, str_replace($search, $replace, $this->files->get($path)));
        }
    }

    protected function getConfigPath(string $name): string
    {
        return $this->laravel['path.config'] . '/' . $name . '.php';
    }
}
