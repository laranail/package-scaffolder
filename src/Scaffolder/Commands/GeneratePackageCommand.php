<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Commands;

use Throwable;
use Illuminate\Support\Str;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Simtabi\Laranail\PackageTools\Support\PathResolver;
use Simtabi\Laranail\PackageScaffolder\Support\StubGenerator;
use Simtabi\Laranail\PackageScaffolder\Config\ScaffolderConfig;
use Simtabi\Laranail\PackageTools\Validation\ValidClassNameRule;
use Simtabi\Laranail\PackageScaffolder\Support\PlaceholderResolver;
use Simtabi\Laranail\PackageTools\Concerns\Commands\HasProgressBar;

/**
 * GeneratePackageCommand - Generate a new Laravel package from stubs
 *
 * Creates a complete package structure with all necessary files
 * from stub templates with placeholder replacement.
 */
class GeneratePackageCommand extends Command
{
    use HasProgressBar;

    protected $signature = 'packager:generate
                            {vendor? : The package vendor name}
                            {package? : The package name}
                            {--i|interactive : Generate package interactively}
                            {--force : Overwrite existing package}
                            {--path= : Custom path for package generation}
                            {--preset= : Named blueprint overlay (e.g. crud)}';

    protected $description = 'Generate a new Laravel package from stubs';

    protected string $vendor;

    protected string $package;

    protected array $additionalData = [];

    /**
     * Execute the console command
     */
    public function handle(): int
    {
        // 4 phases: gather → validate → prepare path → generate.
        // The progress bar tracks the visible steps for the user; granular
        // per-file progress lives inside generatePackage() output.
        $this->startProgress(4);

        $this->setProgressMessage('Gathering package info');
        if (! $this->gatherPackageInfo()) {
            $this->clearProgress();

            return 1;
        }
        $this->advanceProgress();

        $this->setProgressMessage('Validating names');
        if (! $this->validateNames()) {
            $this->clearProgress();

            return 1;
        }
        $this->advanceProgress();

        $this->setProgressMessage('Preparing destination');
        $packagePath = $this->getPackagePath();
        if (file_exists($packagePath) && ! $this->option('force')) {
            $this->clearProgress();
            $this->error("Package already exists at: {$packagePath}");
            $this->info('Use --force to overwrite');

            return 1;
        }
        $this->advanceProgress();

        // Gather additional data if interactive (must happen AFTER progress
        // is cleared so the prompts render cleanly).
        if ($this->option('interactive')) {
            $this->clearProgress();
            $this->gatherAdditionalData();
            // Resume the bar at the last completed step.
            $this->startProgress(4);
            $this->setProgress(3);
        }

        $this->setProgressMessage('Generating files');

        try {
            $this->generatePackage($packagePath);
            $this->advanceProgress();
            $this->finishProgress("✓ Package generated successfully at: {$packagePath}");
            $this->displayNextSteps();

            return 0;
        } catch (Throwable $e) {
            $this->clearProgress();
            $this->error("Failed to generate package: {$e->getMessage()}");

            return 1;
        }
    }

    /**
     * Gather package information from arguments or prompts
     */
    protected function gatherPackageInfo(): bool
    {
        // Get vendor name
        $this->vendor = $this->argument('vendor') ?: $this->ask(
            'Vendor name?',
            ScaffolderConfig::defaultAuthor()['name'] ?? null,
        );

        if (empty($this->vendor)) {
            $this->error('Vendor name is required');

            return false;
        }

        // Get package name
        $this->package = $this->argument('package') ?: $this->ask('Package name?');

        if (empty($this->package)) {
            $this->error('Package name is required');

            return false;
        }

        return true;
    }

    /**
     * Validate vendor and package names
     */
    protected function validateNames(): bool
    {
        $validator = Validator::make([
            'vendor'  => $this->vendor,
            'package' => $this->package,
        ], [
            'vendor'  => ['required', new ValidClassNameRule],
            'package' => ['required', new ValidClassNameRule],
        ]);

        if ($validator->fails()) {
            $this->error('Invalid vendor or package name:');
            foreach ($validator->errors()->all() as $error) {
                $this->error("  • {$error}");
            }

            return false;
        }

        return true;
    }

    /**
     * Gather additional data interactively
     */
    protected function gatherAdditionalData(): void
    {
        $this->info('Gathering additional information...');

        $defaults = ScaffolderConfig::defaults();
        $author = ScaffolderConfig::defaultAuthor();

        $this->additionalData = [
            'description' => $this->ask(
                'Package description?',
                $defaults['description'] ?? null,
            ),
            'license' => $this->ask(
                'License?',
                $defaults['license'] ?? 'MIT',
            ),
            'author' => [
                'name'     => $this->ask('Author name?', $author['name'] ?? null),
                'email'    => $this->ask('Author email?', $author['email'] ?? null),
                'homepage' => $this->ask('Author homepage?', $author['homepage'] ?? null),
            ],
            'route_prefix' => $this->ask(
                'Route prefix?',
                'packages',
            ),
            'singular_route_prefix' => $this->confirm(
                'Use singular route prefix?',
                false,
            ),
        ];
    }

    /**
     * Generate the package
     */
    protected function generatePackage(string $packagePath): void
    {
        // Create placeholder resolver. Backfill the author block from
        // ScaffolderConfig::defaultAuthor() when interactive mode didn't
        // collect one — without this, $AUTHOR_*$ tokens render as literals.
        $merged = array_merge(ScaffolderConfig::defaults(), $this->additionalData);
        if (! isset($merged['author']) || ! is_array($merged['author']) || $merged['author'] === []) {
            $merged['author'] = ScaffolderConfig::defaultAuthor();
        }

        $resolver = PlaceholderResolver::make(
            $this->vendor,
            $this->package,
            $merged,
        );

        // Create stub generator
        $generator = StubGenerator::make(
            $this->getStubsPath(),
            $packagePath,
            $resolver,
        );

        // Show progress
        $this->output->newLine();
        $this->info('Creating package structure...');

        // Parse blueprint to get structure and file mapping
        $blueprint = $this->resolveBlueprint();
        [$directories, $fileMapping] = $this->parseBlueprint($blueprint);

        if ($fileMapping === []) {
            $this->warn('Blueprint is empty — no files will be generated. Check config/scaffolder.php.');
        }

        // Generate directory structure
        $createdDirs = $generator->generateDirectories($directories);
        $this->info('✓ Created ' . count($createdDirs) . ' directories');

        // Generate files from stubs
        $this->info('Generating files from stubs...');
        $stats = $generator->generatePackage($directories, $fileMapping, $this->option('force'));

        // Display stats
        $this->displayGenerationStats($stats);

        // Handle errors
        if (! empty($stats['errors'])) {
            $this->warn('Some files could not be generated:');
            foreach ($stats['errors'] as $error) {
                $this->warn("  • {$error}");
            }
        }
    }

    /**
     * Display generation statistics
     */
    protected function displayGenerationStats(array $stats): void
    {
        $this->info("✓ Generated {$stats['files_generated']} files");

        if ($stats['files_skipped'] > 0) {
            $this->warn("⚠ Skipped {$stats['files_skipped']} existing files");
        }

        if (! empty($stats['errors'])) {
            $this->error('✗ {count: ' . count($stats['errors']) . '} errors occurred');
        }
    }

    /**
     * Get package path
     */
    protected function getPackagePath(): string
    {
        if ($customPath = $this->option('path')) {
            return PathResolver::toAbsolutePath($customPath);
        }

        $basePath = base_path(ScaffolderConfig::outputPath());
        $vendorKebab = Str::kebab($this->vendor);
        $packageKebab = Str::kebab($this->package);

        return PathResolver::joinPaths($basePath, $vendorKebab, $packageKebab);
    }

    /**
     * Get stubs path
     */
    protected function getStubsPath(): string
    {
        return ScaffolderConfig::stubsPath();
    }

    /**
     * Resolve the blueprint to use, layering the requested preset on top.
     *
     * @return array<string, array<string, ?string>>
     */
    protected function resolveBlueprint(): array
    {
        $base = ScaffolderConfig::blueprint();

        $presetName = (string) ($this->option('preset') ?? '');
        if ($presetName === '') {
            return $base;
        }

        $preset = ScaffolderConfig::preset($presetName);
        if ($preset === []) {
            $this->warn("Preset '{$presetName}' not found; using default blueprint.");

            return $base;
        }

        // Merge category-by-category so the preset adds files without
        // discarding sibling categories.
        $merged = $base;
        foreach ($preset as $category => $files) {
            $merged[$category] = array_merge($merged[$category] ?? [], (array) $files);
        }

        return $merged;
    }

    /**
     * Parse blueprint configuration into directories and file mapping
     *
     * @return array [$directories, $fileMapping]
     */
    protected function parseBlueprint(array $blueprint): array
    {
        $directories = [];
        $fileMapping = [];

        foreach ($blueprint as $category => $items) {
            // Skip if category is 'root', files go directly to package root
            $categoryPath = $category === 'root' ? '' : $category;

            foreach ($items as $path => $stub) {
                // Build full path
                $fullPath = $categoryPath ? "$categoryPath/$path" : $path;

                if ($stub === null) {
                    // Directory only (ends with / or is explicitly null)
                    $directories[] = rtrim($fullPath, '/');
                } else {
                    // File with stub
                    $fileMapping[$stub] = $fullPath;

                    // Also ensure parent directory exists
                    $parentDir = dirname($fullPath);
                    if ($parentDir !== '.' && $parentDir !== '') {
                        $directories[] = $parentDir;
                    }
                }
            }
        }

        // Remove duplicates and sort
        $directories = array_values(array_unique($directories));
        sort($directories);

        return [$directories, $fileMapping];
    }

    /**
     * Display next steps
     */
    protected function displayNextSteps(): void
    {
        $packagePath = $this->getPackagePath();
        $vendorKebab = Str::kebab($this->vendor);
        $packageKebab = Str::kebab($this->package);
        $composerName = "{$vendorKebab}/{$packageKebab}";

        // Prefer a host-relative URL for the composer repositories entry.
        // Falls back to the absolute path when the package was generated
        // outside base_path() (e.g. --path=/abs/somewhere).
        $relativeUrl = $this->relativeToBase($packagePath);

        $this->output->newLine();
        $this->info('Next steps:');
        $this->line("  1. Review generated files at: {$packagePath}");
        $this->line("  2. Install package: php artisan packager:install {$this->vendor} {$this->package}");
        $this->line('  3. Or manually add to composer.json:');
        $this->line('');
        $this->line('     "repositories": [');
        $this->line('         {');
        $this->line('             "type": "path",');
        $this->line("             \"url\": \"{$relativeUrl}\",");
        $this->line('             "options": { "symlink": true }');
        $this->line('         }');
        $this->line('     ]');
        $this->line('');
        $this->line("  4. Then run: composer require {$composerName}:*@dev");
        $this->output->newLine();
    }

    /**
     * Convert an absolute package path into a host-relative composer URL
     * (e.g. `./packages/acme/widget`). Falls back to the absolute path
     * when the package lives outside the host's base_path().
     */
    protected function relativeToBase(string $absolutePath): string
    {
        $base = rtrim(base_path(), DIRECTORY_SEPARATOR);

        if (str_starts_with($absolutePath, $base . DIRECTORY_SEPARATOR)) {
            $relative = substr($absolutePath, strlen($base) + 1);

            return './' . $relative;
        }

        return $absolutePath;
    }
}
