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

    public function test_prepends_without_clobbering_existing_hook(): void
    {
        $path = $this->repo . '/.git/hooks/post-commit';
        file_put_contents($path, "#!/bin/sh\necho custom\nexit 1\n");

        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));

        $contents = (string) file_get_contents($path);
        $beginPos = strpos($contents, GitHooksInstaller::BEGIN);
        $customPos = strpos($contents, 'echo custom');
        $this->assertNotFalse($beginPos);
        $this->assertNotFalse($customPos);
        $this->assertLessThan($customPos, $beginPos);
        $this->assertStringEndsWith("exit 1\n", $contents);
    }

    public function test_skips_non_shell_hooks(): void
    {
        $path = $this->repo . '/.git/hooks/pre-push';
        $original = "#!/usr/bin/env python3\nraise SystemExit(1)\n";
        file_put_contents($path, $original);

        $installer = new GitHooksInstaller();
        $installer->install($this->repo);

        $this->assertSame($original, file_get_contents($path));
    }

    /**
     * @dataProvider nonPosixShellShebangProvider
     */
    public function test_skips_fish_and_tcsh_hooks(string $shebang): void
    {
        $path = $this->repo . '/.git/hooks/pre-push';
        $original = $shebang . "\necho custom\n";
        file_put_contents($path, $original);

        $installer = new GitHooksInstaller();
        $installer->install($this->repo);

        $this->assertSame($original, file_get_contents($path));
    }

    /**
     * @return list<array{0: string}>
     */
    public static function nonPosixShellShebangProvider(): array
    {
        return [
            ['#!/usr/bin/env fish'],
            ['#!/bin/fish'],
            ['#!/bin/tcsh'],
            ['#!/usr/bin/tcsh'],
            ['#!/bin/csh'],
        ];
    }

    public function test_accepts_usr_bin_bash_shebang(): void
    {
        $path = $this->repo . '/.git/hooks/post-commit';
        file_put_contents($path, "#!/usr/bin/bash\necho custom\n");

        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));

        $contents = (string) file_get_contents($path);
        $this->assertStringContainsString(GitHooksInstaller::BEGIN, $contents);
        $this->assertStringContainsString('</dev/null', $contents);
    }

    public function test_empty_existing_hook_is_not_chmodded_on_unix(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('chmod semantics are Unix-only');
        }

        $path = $this->repo . '/.git/hooks/post-commit';
        file_put_contents($path, '');
        chmod($path, 0644);

        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));

        $perms = fileperms($path) & 0777;
        $this->assertSame(0644, $perms);
        $this->assertStringContainsString(GitHooksInstaller::BEGIN, (string) file_get_contents($path));
    }

    public function test_respects_core_hooks_path(): void
    {
        $custom = $this->repo . '/custom-hooks';
        mkdir($custom, 0755, true);
        $this->git(['config', 'core.hooksPath', 'custom-hooks']);

        $installer = new GitHooksInstaller();
        $this->assertTrue($installer->install($this->repo));

        $this->assertFileExists($custom . '/post-commit');
        $this->assertFileDoesNotExist($this->repo . '/.git/hooks/post-commit');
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
