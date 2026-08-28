<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Simtabi\Laranail\PackageScaffolder\Support\PlaceholderResolver;

final class PlaceholderResolverBehaviorTest extends TestCase
{
    public function test_view_namespace_uses_laravel_standard_vendor_slash_package(): void
    {
        // Regression for B2 — the resolver used to emit just the package
        // kebab here because resolveAdditionalPlaceholders() overwrote the
        // correct vendor/package value with array_merge.
        $resolver = PlaceholderResolver::make('Acme', 'Widget');

        self::assertSame(
            'acme/widget',
            $resolver->get('VIEW_NAMESPACE'),
            '$VIEW_NAMESPACE$ must follow the Laravel-standard vendor/package convention.',
        );

        self::assertSame(
            'acme/widget',
            $resolver->get('TRANSLATION_NAMESPACE'),
        );
    }

    public function test_legacy_lapackr_aliases_resolve(): void
    {
        // Regression for G3 — lapackr-era stubs using $LICENSE_TYPE$,
        // $NAME_*$, $VENDOR_NAME_*$, $BLADE_VIEWS_SRC$ must keep working.
        $resolver = PlaceholderResolver::make('Acme', 'WidgetSet', [
            'license' => 'mit',
        ]);

        $rendered = $resolver->replace(implode("\n", [
            'license: $LICENSE_TYPE$',
            'views_src: $BLADE_VIEWS_SRC$',
            'vendor_studly: $VENDOR_NAME_STUDLY$',
            'vendor_kebab: $VENDOR_NAME_KEBAB$',
            'name_studly: $NAME_STUDLY$',
            'name_kebab: $NAME_KEBAB$',
            'name_singular_kebab: $NAME_KEBAB_SINGULAR$',
        ]));

        self::assertStringContainsString('license: MIT', $rendered);
        self::assertStringContainsString('views_src: widget-set', $rendered);
        self::assertStringContainsString('vendor_studly: Acme', $rendered);
        self::assertStringContainsString('vendor_kebab: acme', $rendered);
        self::assertStringContainsString('name_studly: WidgetSet', $rendered);
        self::assertStringContainsString('name_kebab: widget-set', $rendered);
        self::assertStringContainsString('name_singular_kebab: widget-set', $rendered);

        // No legacy literal should remain.
        self::assertDoesNotMatchRegularExpression('/\$(LICENSE_TYPE|BLADE_VIEWS_SRC|VENDOR_NAME_[A-Z]+|NAME_[A-Z_]+)\$/', $rendered);
    }

    public function test_canonical_names_take_precedence_over_legacy_aliases(): void
    {
        // If a legacy alias and a canonical name collide on the same key,
        // the canonical resolution wins (no double-resolution).
        $resolver = PlaceholderResolver::make('Acme', 'Widget', ['license' => 'mit']);

        $resolved = $resolver->resolve();

        // $LICENSE$ is canonical; $LICENSE_TYPE$ is legacy. Both must exist
        // and the canonical one must keep its as-provided casing.
        self::assertSame('mit', $resolved['$LICENSE$']);
        self::assertSame('MIT', $resolved['$LICENSE_TYPE$']);
    }

    public function test_class_name_and_model_name_singularize_correctly(): void
    {
        $resolver = PlaceholderResolver::make('Acme', 'Widgets');

        self::assertSame('Widgets', $resolver->get('CLASS_NAME'));
        self::assertSame('Widget', $resolver->get('MODEL_NAME'));
        self::assertSame('widgets', $resolver->get('TABLE_NAME'));
    }

    public function test_curly_aliases_resolve_alongside_dollar_tokens(): void
    {
        // Stubs in the existing bundle use Mustache-style `{{token}}`
        // placeholders; the resolver must render them with the same
        // values as `$DOLLAR$` tokens.
        $resolver = PlaceholderResolver::make('Acme', 'Widget', [
            'description'     => 'My package',
            'author'          => ['name' => 'Mx Author', 'email' => 'mx@example.com'],
            'laravel_version' => '^13.0',
            'php_version'     => '^8.3',
        ]);

        $content = implode("\n", [
            'namespace: {{namespace}}',
            'controller: {{controller_name}}',
            'model: {{model_name}}',
            'table: {{table_name}}',
            'package: {{package}}',
            'vendor: {{vendor}}',
            'package_studly: {{package_studly}}',
            'description: {{description}}',
            'author_name: {{author_name}}',
            'author_email: {{author_email}}',
            'laravel: {{laravel_version}}',
            'php: {{php_version}}',
            'mixed: $ROOT_CLASS_NAMESPACE$\\Http\\Controllers\\{{controller_name}}',
        ]);

        $rendered = $resolver->replace($content);

        self::assertStringContainsString('namespace: Acme\\Widget', $rendered);
        self::assertStringContainsString('controller: WidgetController', $rendered);
        self::assertStringContainsString('model: Widget', $rendered);
        self::assertStringContainsString('table: widgets', $rendered);
        self::assertStringContainsString('package: widget', $rendered);
        self::assertStringContainsString('vendor: acme', $rendered);
        self::assertStringContainsString('package_studly: Widget', $rendered);
        self::assertStringContainsString('description: My package', $rendered);
        self::assertStringContainsString('author_name: Mx Author', $rendered);
        self::assertStringContainsString('author_email: mx@example.com', $rendered);
        self::assertStringContainsString('laravel: ^13.0', $rendered);
        self::assertStringContainsString('php: ^8.3', $rendered);
        self::assertStringContainsString('mixed: Acme\\Widget\\Http\\Controllers\\WidgetController', $rendered);

        // No `{{curly}}` literal should remain.
        self::assertDoesNotMatchRegularExpression('/\{\{[a-zA-Z_]+\}\}/', $rendered);
    }
}
