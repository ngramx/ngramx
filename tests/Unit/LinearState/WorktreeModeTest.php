<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use Ngramx\LinearState\WorktreeMode;
use PHPUnit\Framework\TestCase;

class WorktreeModeTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/ngramx-worktree-mode-' . uniqid('', true);
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tmpDir);
    }

    public function test_it_writes_and_reads_author_mode(): void
    {
        $this->assertTrue(WorktreeMode::write($this->tmpDir, WorktreeMode::AUTHOR));
        $this->assertSame(WorktreeMode::AUTHOR, WorktreeMode::read($this->tmpDir));
        $this->assertFileExists($this->tmpDir . '/.ngramx/worktree-mode');
    }

    public function test_it_rejects_invalid_mode(): void
    {
        $this->assertFalse(WorktreeMode::write($this->tmpDir, 'spectator'));
        $this->assertNull(WorktreeMode::read($this->tmpDir));
    }

    public function test_issue_key_from_slug(): void
    {
        $this->assertSame('GIG-5132', WorktreeMode::issueKeyFromSlug('gig-5132'));
        $this->assertSame('GIG-5132', WorktreeMode::issueKeyFromSlug('GIG-5132-add-emit'));
        $this->assertNull(WorktreeMode::issueKeyFromSlug('feat/no-ticket'));
    }

    public function test_read_walking_up_finds_mode_from_subdirectory(): void
    {
        WorktreeMode::write($this->tmpDir, WorktreeMode::REVIEW);
        $nested = $this->tmpDir . '/app/src';
        mkdir($nested, 0755, true);

        $this->assertSame(WorktreeMode::REVIEW, WorktreeMode::readWalkingUp($nested));
    }

    private function removeDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $child = $path . '/' . $entry;
            is_dir($child) ? $this->removeDirectory($child) : @unlink($child);
        }

        @rmdir($path);
    }
}
