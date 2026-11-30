<?php

declare(strict_types=1);

namespace Simtabi\Laranail\PackageScaffolder\Services\Development;

use Symfony\Component\Process\Process;

/**
 * GitService - Git repository operations
 *
 * Handles Git operations for packages
 */
class GitService
{
    /**
     * Get Git status for a path
     *
     * @param string $path Repository path
     *
     * @return array{branch: string, ahead: int, behind: int, dirty: bool}
     */
    public function status(string $path): array
    {
        if (! $this->isGitRepository($path)) {
            return [
                'branch' => '',
                'ahead'  => 0,
                'behind' => 0,
                'dirty'  => false,
            ];
        }

        return [
            'branch' => $this->getCurrentBranch($path),
            'ahead'  => $this->getAheadCount($path),
            'behind' => $this->getBehindCount($path),
            'dirty'  => ! $this->isClean($path),
        ];
    }

    /**
     * Commit changes
     *
     * @param string $path Repository path
     * @param string $message Commit message
     */
    public function commit(string $path, string $message): void
    {
        $process = new Process(['git', 'commit', '-m', $message], $path);
        $process->run();
    }

    /**
     * Push to remote
     *
     * @param string $path Repository path
     * @param string $remote Remote name
     * @param string $branch Branch name
     */
    public function push(string $path, string $remote = 'origin', string $branch = 'main'): void
    {
        $process = new Process(['git', 'push', $remote, $branch], $path);
        $process->run();
    }

    /**
     * Create and push tag
     *
     * @param string $path Repository path
     * @param string $version Tag version
     */
    public function tag(string $path, string $version): void
    {
        // Create tag
        $createProcess = new Process(['git', 'tag', $version], $path);
        $createProcess->run();

        // Push tag
        $pushProcess = new Process(['git', 'push', 'origin', $version], $path);
        $pushProcess->run();
    }

    /**
     * Check if working directory is clean
     *
     * @param string $path Repository path
     */
    public function isClean(string $path): bool
    {
        $process = new Process(['git', 'status', '--porcelain'], $path);
        $process->run();

        return empty(trim($process->getOutput()));
    }

    /**
     * Check if path is a Git repository
     *
     * @param string $path Path to check
     */
    public function isGitRepository(string $path): bool
    {
        return is_dir($path . '/.git');
    }

    /**
     * Initialise a Git repository in $path and create the first commit.
     *
     * Idempotent: a no-op if $path is already a Git repo and HEAD points
     * at at least one commit. Returns false on failure (e.g. nothing to
     * commit, $path missing, git binary absent).
     *
     * @param string $path Package directory (must exist)
     * @param string $message First-commit message
     * @param string $branch Initial branch name (default 'main')
     */
    public function init(string $path, string $message = 'Initial commit', string $branch = 'main'): bool
    {
        if (! is_dir($path)) {
            return false;
        }

        if (! $this->isGitRepository($path)) {
            $initProcess = new Process(['git', 'init', '-b', $branch], $path);
            $initProcess->run();

            if (! $initProcess->isSuccessful()) {
                // Older git releases reject -b on `git init`. Fall back to
                // a vanilla init followed by an explicit branch switch.
                $fallback = new Process(['git', 'init'], $path);
                $fallback->run();

                if (! $fallback->isSuccessful()) {
                    return false;
                }

                (new Process(['git', 'symbolic-ref', 'HEAD', "refs/heads/{$branch}"], $path))->run();
            }
        }

        // Skip if HEAD already has a commit.
        $hasCommitCheck = new Process(['git', 'rev-parse', '--verify', 'HEAD'], $path);
        $hasCommitCheck->run();

        if ($hasCommitCheck->isSuccessful()) {
            return true;
        }

        $add = new Process(['git', 'add', '-A'], $path);
        $add->run();

        if (! $add->isSuccessful()) {
            return false;
        }

        $commit = new Process(['git', 'commit', '-m', $message], $path);
        $commit->run();

        return $commit->isSuccessful();
    }

    /**
     * First-time publish: `init` (if needed), add the remote, then push.
     *
     * The provided remote URL is passed through Symfony Process's
     * argument-array form, so no shell injection is possible — but we
     * still sanity-check it for shape so a malformed URL fails fast.
     *
     * @param string $path Package directory
     * @param string $remoteUrl Git URL (https://… or git@…)
     * @param string $remoteName Remote name (default 'origin')
     * @param string $branch Branch to push (default 'main')
     */
    public function bootstrap(
        string $path,
        string $remoteUrl,
        string $remoteName = 'origin',
        string $branch = 'main',
    ): bool {
        if (! $this->isValidRemoteUrl($remoteUrl)) {
            return false;
        }

        if (! $this->init($path, 'Initial commit', $branch)) {
            return false;
        }

        // Add or replace the remote idempotently.
        $listRemotes = new Process(['git', 'remote'], $path);
        $listRemotes->run();
        $remotes = preg_split('/\s+/', trim($listRemotes->getOutput())) ?: [];

        $remoteProcess = in_array($remoteName, $remotes, true)
            ? new Process(['git', 'remote', 'set-url', $remoteName, $remoteUrl], $path)
            : new Process(['git', 'remote', 'add', $remoteName, $remoteUrl], $path);

        $remoteProcess->run();

        if (! $remoteProcess->isSuccessful()) {
            return false;
        }

        $push = new Process(['git', 'push', '-u', $remoteName, $branch], $path);
        $push->run();

        return $push->isSuccessful();
    }

    /**
     * Shape check for a Git remote URL. Accepts https://, http://,
     * git://, ssh://, and the scp-style `user@host:path` form.
     */
    protected function isValidRemoteUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        return (bool) preg_match(
            '#^(https?|git|ssh)://[^\s]+|^[\w.-]+@[\w.-]+:[\w./~-]+#',
            $url,
        );
    }

    /**
     * Get current branch name
     *
     * @param string $path Repository path
     */
    protected function getCurrentBranch(string $path): string
    {
        $process = new Process(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], $path);
        $process->run();

        return trim($process->getOutput());
    }

    /**
     * Get commits ahead of remote
     *
     * @param string $path Repository path
     */
    protected function getAheadCount(string $path): int
    {
        $process = new Process(['git', 'rev-list', '--count', 'HEAD', '@{u}..HEAD'], $path);
        $process->run();

        return (int) trim($process->getOutput());
    }

    /**
     * Get commits behind remote
     *
     * @param string $path Repository path
     */
    protected function getBehindCount(string $path): int
    {
        $process = new Process(['git', 'rev-list', '--count', 'HEAD..@{u}'], $path);
        $process->run();

        return (int) trim($process->getOutput());
    }
}
