<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Scaffolder Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Scaffolder SCAFFOLDING operations.
    | Access via: config('scaffolder.*')
    | This config is NEVER used by Package runtime operations.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Project Configuration
    |--------------------------------------------------------------------------
    |
    | These settings define your project's base configuration. The scaffolder
    | uses these values to generate proper namespaces, tags, and paths.
    |
    */
    'project' => [
        // Root namespace of your application (e.g., 'App', 'MyCompany\MyApp')
        'namespace' => env('SCAFFOLDER_NAMESPACE', 'App'),

        // Prefix for publish tags (e.g., 'app', 'mycompany')
        'tag_prefix' => env('SCAFFOLDER_TAG_PREFIX', 'app'),

        // Vendor name from composer.json (e.g., 'vendor')
        'vendor' => env('SCAFFOLDER_VENDOR', 'vendor'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Path Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the directory structure for scaffolding operations.
    | Supports standard Laravel apps, modular apps, and monorepo structures.
    |
    */
    'paths' => [
        // Stubs directory for templates. When left as null (default), the
        // scaffolder uses the bundled stubs shipped with the package — see
        // ScaffolderConfig::stubsPath(). Override via env or by publishing
        // this config and pointing at your own stubs folder.
        'stubs' => env('SCAFFOLDER_STUBS_PATH'),

        // Output directory for generated packages
        'output' => env('SCAFFOLDER_OUTPUT_PATH', 'packages'),

        // Modules directory (e.g., 'modules', 'app/Modules')
        'modules' => env('SCAFFOLDER_MODULES_PATH', 'modules'),

        // Packages directory (e.g., 'packages', 'platform/packages')
        'packages' => env('SCAFFOLDER_PACKAGES_PATH', 'packages'),

        // Base path for resolution (defaults to Laravel base_path())
        'base' => env('SCAFFOLDER_BASE_PATH', null),
    ],

    /*
    |--------------------------------------------------------------------------
    | Namespace Conventions
    |--------------------------------------------------------------------------
    |
    | Define the namespace structure for different component types when
    | scaffolding. These are relative to the project namespace.
    |
    */
    'namespaces' => [
        // View components namespace (e.g., 'View\Components')
        'view_components' => 'View\\Components',

        // Livewire components namespace (e.g., 'Http\Livewire')
        'livewire' => 'Http\\Livewire',

        // Controllers namespace (e.g., 'Http\Controllers')
        'controllers' => 'Http\\Controllers',

        // Models namespace (e.g., 'Models')
        'models' => 'Models',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pattern Configuration
    |--------------------------------------------------------------------------
    |
    | Define patterns for generating dynamic values during scaffolding.
    | Available variables:
    | {project}      - Project namespace from config
    | {module}       - Module name (StudlyCase)
    | {module_kebab} - Module name (kebab-case)
    | {prefix}       - Tag prefix from config
    | {vendor}       - Vendor name from config
    | {type}         - Component/resource type
    | {component_ns} - Component namespace from config
    |
    */
    'patterns' => [
        // Component namespace pattern
        // Example: 'App\Blog\View\Components'
        'component_namespace' => '{project}\\{module}\\{component_ns}',

        // Publish tag pattern
        // Example: 'app-blog-views'
        'publish_tag' => '{prefix}-{module_kebab}-{type}',

        // Livewire component alias pattern
        // Example: 'blog::posts.index'
        'livewire_alias' => '{module_kebab}::{name}',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Package Type
    |--------------------------------------------------------------------------
    |
    | Default package type when scaffolding new packages.
    | Options: 'full', 'minimal', 'api', 'both'
    |
    */
    'default_type' => env('SCAFFOLDER_DEFAULT_TYPE', 'both'),

    /*
    |--------------------------------------------------------------------------
    | Default Author
    |--------------------------------------------------------------------------
    |
    | Default author information for generated packages.
    |
    */
    'default_author' => [
        'name'  => env('SCAFFOLDER_AUTHOR_NAME', 'Package Author'),
        'email' => env('SCAFFOLDER_AUTHOR_EMAIL', 'author@example.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scaffolding Features
    |--------------------------------------------------------------------------
    |
    | Features to include when scaffolding packages.
    | These control what gets scaffolded, NOT runtime behavior.
    |
    */
    'features' => [
        'vite'           => true,
        'tailwind'       => true,
        'pest'           => true,
        'phpstan'        => true,
        'github_actions' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Package Defaults
    |--------------------------------------------------------------------------
    |
    | Default values used when generating new packages.
    |
    */
    'defaults' => [
        'license'         => 'MIT',
        'php_version'     => '^8.3',
        'laravel_version' => '^12.0',
        'description'     => 'A Laravel package',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-Detection
    |--------------------------------------------------------------------------
    |
    | Enable automatic detection of project configuration from composer.json.
    | When enabled, the scaffolder will attempt to detect your project's
    | namespace, vendor name, and structure automatically.
    |
    */
    'auto_detect' => [
        'enabled' => env('SCAFFOLDER_AUTO_DETECT_ENABLED', true),

        // Paths to check for PSR-4 namespace detection
        'psr4_paths' => ['app/', 'src/'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Blueprint — Default Scaffold
    |--------------------------------------------------------------------------
    |
    | Maps stub paths (under paths.stubs) to destination paths inside the
    | generated package. The GeneratePackageCommand walks this map.
    |
    | Format:
    |   '<category>' => [
    |       '<dest-relative-path>' => '<stub-relative-path>' | null,
    |       ...
    |   ]
    |
    | A value of `null` means "create the directory; no file". Otherwise the
    | stub at <stub-relative-path> is rendered through PlaceholderResolver
    | and written to <category>/<dest-relative-path> (or just <dest-relative-path>
    | when category === 'root').
    |
    | Destination paths may themselves contain placeholder tokens — e.g.
    | `src/Models/$CLASS_NAME$.php` — which are resolved before write.
    |
    | Override per-environment with SCAFFOLDER_BLUEPRINT (path to a php file
    | returning the same structure) or by publishing this config.
    |
    */
    'blueprint' => [
        'root' => [
            'composer.json'      => 'composer.stub',
            'README.md'          => 'README.md.stub',
            'LICENSE.md'         => 'LICENSE.md.stub',
            'CHANGELOG.md'       => 'CHANGELOG.md.stub',
            'CONTRIBUTING.md'    => 'CONTRIBUTING.md.stub',
            'SECURITY.md'        => 'SECURITY.md.stub',
            '.gitignore'         => 'gitignore.stub',
            '.editorconfig'      => 'editorconfig.stub',
            'phpunit.xml'        => 'phpunit.stub',
            'package.json'       => 'package.stub',
            'vite.config.js'     => 'vite.config.stub',
            'tailwind.config.js' => 'tailwind.config.stub',
            'postcss.config.js'  => 'postcss.config.stub',
        ],

        'config' => [
            // Convention: config file is named after the package itself
            // (e.g. config/widget.php) — matches the ServiceProvider stub's
            // mergeConfigFrom() / publishes() paths and Laravel's usual
            // `config('widget.x')` access pattern.
            '$PACKAGE_KEBAB$.php' => 'config/config.stub',
        ],

        'src' => [
            'Providers/$CLASS_NAME$ServiceProvider.php'   => 'src/Providers/ServiceProvider.stub',
            'Facades/$CLASS_NAME$.php'                    => 'src/Facades/Package.stub',
            'Models/$MODEL_NAME$.php'                     => 'src/Models/Model.stub',
            'Commands/Install$CLASS_NAME$Command.php'     => 'src/Commands/InstallCommand.stub',
            'Http/Controllers/$CLASS_NAME$Controller.php' => 'src/Http/Controllers/Controller.stub',
        ],

        'database' => [
            'migrations/create_$TABLE_NAME$_table.php' => 'database/migrations/create_table.stub',
            'factories/$MODEL_NAME$Factory.php'        => 'database/factories/Factory.stub',
            'seeders/$CLASS_NAME$Seeder.php'           => 'database/seeders/Seeder.stub',
        ],

        'routes' => [
            'web.php' => 'routes/web.stub',
            'api.php' => 'routes/api.stub',
        ],

        'resources' => [
            'views/index.blade.php'  => 'resources/views/index.blade.stub',
            'lang/en/messages.php'   => 'resources/lang/en/messages.stub',
            'lang/en/validation.php' => 'resources/lang/en/validation.stub',
            'assets/scripts/app.js'  => 'resources/assets/scripts/app.stub',
            'assets/styles/app.css'  => 'resources/assets/styles/app.stub',
        ],

        'helpers' => [
            'helpers.php' => 'helpers/helpers.stub',
        ],

        'tests' => [
            'Pest.php'                            => 'tests/Pest.stub',
            'TestCase.php'                        => 'tests/TestCase.stub',
            'Unit/$CLASS_NAME$UnitTest.php'       => 'tests/Unit/UnitTest.stub',
            'Feature/$CLASS_NAME$FeatureTest.php' => 'tests/Feature/FeatureTest.stub',
        ],

        '.github' => [
            'workflows/tests.yml' => '.github/workflows/tests.yml.stub',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Presets
    |--------------------------------------------------------------------------
    |
    | Named overlays that extend (or override) the default blueprint when
    | invoked with --preset=<name>. The 'crud' preset adds the full
    | controller/request/resource/repository scaffolding that lapackr used
    | to generate by default — see ADR-0014.
    |
    */
    'presets' => [
        'crud' => [
            'src' => [
                'Http/Controllers/$CLASS_NAME$Controller.php'        => 'src/Http/Controllers/WebController.stub',
                'Http/Controllers/Api/$CLASS_NAME$ApiController.php' => 'src/Http/Controllers/Api/ApiController.stub',
                'Http/Requests/Create$CLASS_NAME$Request.php'        => 'src/Http/Requests/CreateRequest.stub',
                'Http/Requests/Update$CLASS_NAME$Request.php'        => 'src/Http/Requests/UpdateRequest.stub',
                'Http/Requests/Get$CLASS_NAME$Request.php'           => 'src/Http/Requests/GetRequest.stub',
                'Http/Resources/$CLASS_NAME$Resource.php'            => 'src/Http/Resources/Resource.stub',
                'Repositories/Eloquent/$CLASS_NAME$Repository.php'   => 'src/Repositories/Eloquent/Repository.stub',
                'Repositories/Interfaces/$CLASS_NAME$Interface.php'  => 'src/Repositories/Interfaces/Interface.stub',
                'Providers/RouteServiceProvider.php'                 => 'src/Providers/RouteServiceProvider.stub',
            ],
            'database' => [
                'seeders/DatabaseSeeder.php' => 'database/seeders/DatabaseSeeder.stub',
            ],
            'resources' => [
                'views/create.blade.php' => 'resources/views/create.blade.stub',
                'views/edit.blade.php'   => 'resources/views/edit.blade.stub',
            ],
        ],

        // `--preset=demo` overlays a self-contained showcase page (Blade
        // components, layout, lang file, demo route, sample compiled
        // assets) so a freshly-scaffolded package has something visible
        // to demonstrate the moment it boots. Drop or rewrite when
        // graduating to real content.
        'demo' => [
            'routes' => [
                'demo.php' => 'routes/demo-routes.stub',
            ],
            'resources' => [
                'views/demo.blade.php'               => 'resources/views/demo.blade.stub',
                'views/layouts/app.blade.php'        => 'resources/views/layouts/app.blade.stub',
                'views/components/badge.blade.php'   => 'resources/views/components/badge.blade.stub',
                'views/components/card.blade.php'    => 'resources/views/components/card.blade.stub',
                'views/components/code.blade.php'    => 'resources/views/components/code.blade.stub',
                'views/components/grid.blade.php'    => 'resources/views/components/grid.blade.stub',
                'views/components/layout.blade.php'  => 'resources/views/components/layout.blade.stub',
                'views/components/section.blade.php' => 'resources/views/components/section.blade.stub',
                'lang/en/demo.php'                   => 'resources/lang/en/demo.stub',
            ],
            'public' => [
                'assets/css/styles.css' => 'public/assets/css/styles.stub',
                'assets/js/scripts.js'  => 'public/assets/js/scripts.stub',
            ],
        ],
    ],
];
