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
        // $defaultTeam is intentionally unused — never invent a team prefix from
        // a bare folder/number (that minted bogus keys like APP-2 / GIG-5133).
        $cwd = $this->normalizePath($cwd);
        $branch = $this->git->getCurrentBranch($cwd);
        if (is_string($branch) && $branch !== '') {
            $slug = WorktreeIdentity::deriveTicketSlug($branch, '');
            $key = WorktreeMode::issueKeyFromSlug($slug);
            if (is_string($key) && $key !== '') {
                return $key;
            }
        }

        // Folder fallback only when the leaf already looks like team-number
        // (e.g. gig-5133-repo). Never use normalizeTicket — it invents keys
        // from names like app2 / php8-project / bare digits.
        $folder = basename($cwd);
        if (preg_match('/^([A-Za-z]+)-(\d+)(?:$|-)/', $folder, $matches) === 1) {
            return strtoupper($matches[1]) . '-' . $matches[2];
        }

        return null;
    }

    private function normalizePath(string $cwd): string
    {
        $real = realpath($cwd);

        return $real !== false ? $real : rtrim($cwd, '/\\');
    }
}
