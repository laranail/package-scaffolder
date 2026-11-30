<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Tests\Unit;

use Illuminate\Contracts\Console\Kernel;
use Simtabi\Laranail\PackageScaffolder\Tests\TestCase;
use Simtabi\Laranail\PackageScaffolder\Commands\SetNamespaceCommand;

final class SetNamespaceCommandTest extends TestCase
{
    public function test_command_is_registered(): void
    {
        $registered = array_keys($this->app->make(Kernel::class)->all());
        self::assertContains('packager:set-namespace', $registered);
    }

    public function test_command_class_resolves(): void
    {
        $command = $this->app->make(SetNamespaceCommand::class);
        self::assertInstanceOf(SetNamespaceCommand::class, $command);
        self::assertSame('packager:set-namespace', $command->getName());
    }

    public function test_command_aborts_on_empty_name(): void
    {
        $exit = $this->artisan('packager:set-namespace', ['name' => ''])
            ->assertExitCode(1)
            ->run();
        self::assertSame(1, $exit);
    }
}
