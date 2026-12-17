<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use Ngramx\Git\GitRepositoryService;
use Ngramx\LinearState\TicketKeyResolver;
use PHPUnit\Framework\TestCase;

class TicketKeyResolverTest extends TestCase
{
    public function test_resolves_from_branch(): void
    {
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('gig-5133-install-hooks');

        $resolver = new TicketKeyResolver($git);
        $this->assertSame('GIG-5133', $resolver->fromCwd('/tmp/any'));
    }

    public function test_falls_back_to_folder_name_when_slug_shaped(): void
    {
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('main');

        $dir = sys_get_temp_dir() . '/gig-4242-something-' . uniqid('', true);
        mkdir($dir, 0755, true);

        try {
            $resolver = new TicketKeyResolver($git);
            $this->assertSame('GIG-4242', $resolver->fromCwd($dir));
        } finally {
            @rmdir($dir);
        }
    }

    public function test_does_not_invent_keys_from_ordinary_folder_names(): void
    {
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('main');

        foreach (['app2', 'php8-project', '5133'] as $name) {
            $dir = sys_get_temp_dir() . '/' . $name . '-' . uniqid('', true);
            mkdir($dir, 0755, true);
            try {
                $resolver = new TicketKeyResolver($git);
                $this->assertNull($resolver->fromCwd($dir), $name);
            } finally {
                @rmdir($dir);
            }
        }
    }

    public function test_returns_null_without_ticket_pattern(): void
    {
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('main');

        $dir = sys_get_temp_dir() . '/plain-repo-' . uniqid('', true);
        mkdir($dir, 0755, true);

        try {
            $resolver = new TicketKeyResolver($git);
            $this->assertNull($resolver->fromCwd($dir));
        } finally {
            @rmdir($dir);
        }
    }
}
