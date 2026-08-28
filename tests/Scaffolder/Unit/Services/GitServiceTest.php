<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Tests\Unit\Services;

use ReflectionMethod;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Simtabi\Laranail\PackageScaffolder\Services\Development\GitService;

final class GitServiceTest extends TestCase
{
    private static bool $gitAvailable;

    private string $sandbox;

    private GitService $git;

    public static function setUpBeforeClass(): void
    {
        $probe = new Process(['git', '--version']);
        $probe->run();
        self::$gitAvailable = $probe->isSuccessful();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$gitAvailable) {
            $this->markTestSkipped('git binary not available on PATH');
        }

        $this->sandbox = sys_get_temp_dir() . '/laranail-git-svc-' . bin2hex(random_bytes(6));
        mkdir($this->sandbox, 0o755, true);
        file_put_contents($this->sandbox . '/README.md', "# fixture\n");

        $this->git = new GitService;
    }

    protected function tearDown(): void
    {
        if (is_dir($this->sandbox)) {
            $this->rmrf($this->sandbox);
        }

        parent::tearDown();
    }

    public function test_init_creates_repo_and_first_commit(): void
    {
        $ok = $this->git->init($this->sandbox);

        self::assertTrue($ok);
        self::assertDirectoryExists($this->sandbox . '/.git');

        // Verify HEAD points at a commit.
        $headProcess = new Process(['git', 'rev-parse', '--verify', 'HEAD'], $this->sandbox);
        $headProcess->run();
        self::assertTrue($headProcess->isSuccessful(), 'No commit on HEAD after init.');
    }

    public function test_init_is_idempotent(): void
    {
        self::assertTrue($this->git->init($this->sandbox));
        // Second call must succeed and NOT create a duplicate commit.
        self::assertTrue($this->git->init($this->sandbox));

        $countProcess = new Process(['git', 'rev-list', '--count', 'HEAD'], $this->sandbox);
        $countProcess->run();
        self::assertSame('1', trim($countProcess->getOutput()));
    }

    public function test_init_returns_false_on_missing_path(): void
    {
        self::assertFalse($this->git->init($this->sandbox . '/does-not-exist'));
    }

    public function test_bootstrap_rejects_malformed_remote_url(): void
    {
        // No init/push attempted because the URL fails the shape check.
        self::assertFalse($this->git->bootstrap($this->sandbox, 'not a url'));
        self::assertFalse($this->git->bootstrap($this->sandbox, ''));
        self::assertDirectoryDoesNotExist(
            $this->sandbox . '/.git',
            'bootstrap with bad URL must not have run git init',
        );
    }

    public function test_bootstrap_accepts_well_formed_urls(): void
    {
        // PHP 8.4: setAccessible() is deprecated for non-public methods —
        // ReflectionMethod can invoke them directly.
        $method = new ReflectionMethod(GitService::class, 'isValidRemoteUrl');

        foreach (['https://github.com/acme/widget.git', 'git@github.com:acme/widget.git', 'ssh://git@example.com/repo'] as $url) {
            self::assertTrue($method->invoke($this->git, $url), "Should accept {$url}");
        }
    }

    private function rmrf(string $dir): void
    {
        $items = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) && ! is_link($path) ? $this->rmrf($path) : unlink($path);
        }
        rmdir($dir);
    }
}
