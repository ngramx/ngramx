<?php

declare(strict_types=1);

namespace Ngramx\Git;

/**
 * Keeps nested worktrees from polluting the parent checkout.
 *
 * Worktrees created under .ngramx/worktrees/ live inside the main working tree,
 * so without help git would report them as untracked and Cursor would index
 * them. We use .git/info/exclude (local-only, never committed) to hide them from
 * git, and a .cursorignore entry so the parent Cursor window stops indexing them.
 *
 * Linked worktrees store a `.git` *file* pointing at the admin dir; excludes are
 * written to the common git dir so they apply inside those checkouts too.
 */
class GitExcludeManager
{
    /**
     * Ensure an entry exists in the repository's .git/info/exclude file.
     */
    public function ensureExcluded(string $repositoryPath, string $entry): void
    {
        $commonGitDir = $this->resolveCommonGitDir($repositoryPath);
        if ($commonGitDir === null) {
            return;
        }

        $infoDir = $commonGitDir . '/info';
        if (!is_dir($infoDir)) {
            @mkdir($infoDir, 0755, true);
        }

        $this->ensureLineInFile($infoDir . '/exclude', $entry);
    }

    /**
     * Ensure an entry exists in the repository root's .cursorignore file.
     */
    public function ensureCursorIgnored(string $repositoryPath, string $entry): void
    {
        $this->ensureLineInFile($repositoryPath . '/.cursorignore', $entry);

        // Keep the generated .cursorignore out of the parent's git status the
        // same way we hide the worktrees themselves, so the file stays a purely
        // local artifact rather than dirtying the working tree. This is a no-op
        // in repos that already track .cursorignore (git never ignores tracked
        // files).
        $this->ensureExcluded($repositoryPath, '/.cursorignore');
    }

    /**
     * Resolve the common git directory for a checkout (main or linked worktree).
     */
    public function resolveCommonGitDir(string $repositoryPath): ?string
    {
        $gitDir = $this->resolveGitDir($repositoryPath);
        if ($gitDir === null) {
            return null;
        }

        $commondirFile = $gitDir . '/commondir';
        if (!is_file($commondirFile)) {
            return $gitDir;
        }

        $relative = trim((string) file_get_contents($commondirFile));
        if ($relative === '') {
            return $gitDir;
        }

        $common = $gitDir . '/' . $relative;
        $resolved = realpath($common);

        return $resolved !== false ? $resolved : $common;
    }

    private function resolveGitDir(string $repositoryPath): ?string
    {
        $gitPath = rtrim($repositoryPath, '/\\') . DIRECTORY_SEPARATOR . '.git';

        if (is_dir($gitPath)) {
            return $gitPath;
        }

        if (!is_file($gitPath)) {
            return null;
        }

        $contents = trim((string) file_get_contents($gitPath));
        if (preg_match('/^gitdir:\s*(.+)$/i', $contents, $matches) !== 1) {
            return null;
        }

        $gitDir = trim($matches[1]);
        if ($gitDir === '') {
            return null;
        }

        if (!$this->isAbsolutePath($gitDir)) {
            $gitDir = rtrim($repositoryPath, '/\\') . DIRECTORY_SEPARATOR . $gitDir;
        }

        $resolved = realpath($gitDir);

        return $resolved !== false ? $resolved : $gitDir;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || (strlen($path) > 2 && ctype_alpha($path[0]) && $path[1] === ':');
    }

    /**
     * Append a line to a file if it is not already present (idempotent).
     */
    private function ensureLineInFile(string $file, string $entry): void
    {
        $entry = trim($entry);
        if ($entry === '') {
            return;
        }

        $existing = is_file($file) ? (file_get_contents($file) ?: '') : '';

        $lines = preg_split('/\r\n|\r|\n/', $existing) ?: [];
        foreach ($lines as $line) {
            if (trim($line) === $entry) {
                return;
            }
        }

        $prefix = ($existing === '' || str_ends_with($existing, "\n")) ? '' : "\n";
        file_put_contents($file, $prefix . $entry . "\n", FILE_APPEND);
    }
}
