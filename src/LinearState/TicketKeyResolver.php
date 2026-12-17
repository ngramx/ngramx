<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

use Ngramx\Git\GitRepositoryService;
use Ngramx\Worktree\WorktreeIdentity;

/**
 * Resolve a Linear issue key from a checkout path (branch → slug → GIG-123).
 */
final class TicketKeyResolver
{
    public function __construct(
        private readonly GitRepositoryService $git = new GitRepositoryService(),
    ) {
    }

    /**
     * @return non-empty-string|null Uppercase issue key, or null when no ticket pattern is found.
     */
    public function fromCwd(string $cwd, string $defaultTeam = 'gig'): ?string
    {
        $cwd = $this->normalizePath($cwd);
        $branch = $this->git->getCurrentBranch($cwd);
        if (is_string($branch) && $branch !== '') {
            $slug = WorktreeIdentity::deriveTicketSlug($branch, '');
            $key = WorktreeMode::issueKeyFromSlug($slug);
            if ($key !== null) {
                return $key;
            }
        }

        $folder = basename($cwd);
        $slug = WorktreeIdentity::normalizeTicket($folder, $defaultTeam);
        $key = WorktreeMode::issueKeyFromSlug($slug);
        if ($key !== null) {
            return $key;
        }

        return null;
    }

    private function normalizePath(string $cwd): string
    {
        $real = realpath($cwd);

        return $real !== false ? $real : rtrim($cwd, '/\\');
    }
}
