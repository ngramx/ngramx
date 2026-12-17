<?php

declare(strict_types=1);

namespace Tests\Unit\Agents;

use Ngramx\Agents\GitHooksInstaller;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class GitHooksInstallerTest extends TestCase
{
    private string $repo;

    protected function setUp(): void
    {
        $this->repo = sys_get_temp_dir() . '/ngramx_git_hooks_' . uniqid('', true);
        mkdir($this->repo, 0755, true);
        $this->git(['init']);
        $this->git(['config', 'user.email', 'test@example.com']);
        $this->git(['config', 'user.name', 'Test']);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->repo);
    }

    public function test_installs_post_commit_and_pre_push_with_markers(): void
    {
        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));
        $this->assertFalse($installer->install($this->repo));

        foreach (['post-commit', 'pre-push'] as $hook) {
            $path = $this->repo . '/.git/hooks/' . $hook;
            $this->assertFileExists($path);
            $contents = (string) file_get_contents($path);
            $this->assertStringContainsString(GitHooksInstaller::BEGIN, $contents);
            $this->assertStringContainsString('ngramx linear hook work-started', $contents);
            $this->assertStringContainsString(GitHooksInstaller::END, $contents);
        }
    }

    public function test_appends_without_clobbering_existing_hook(): void
    {
        $path = $this->repo . '/.git/hooks/post-commit';
        file_put_contents($path, "#!/bin/sh\necho custom\n");

        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));

        $contents = (string) file_get_contents($path);
        $this->assertStringContainsString('echo custom', $contents);
        $this->assertStringContainsString(GitHooksInstaller::BEGIN, $contents);
    }

    /**
     * @param list<string> $args
     */
    private function git(array $args): void
    {
        $process = new Process(array_merge(['git'], $args), $this->repo);
        $process->mustRun();
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
