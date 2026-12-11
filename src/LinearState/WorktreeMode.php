<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * Durable author/review marker for a checkout (`.ngramx/worktree-mode`).
 *
 * Author mode may emit `work.started` / `agent.*`. Review mode must not,
 * unless the caller explicitly claims the ticket (`--claim`).
 */
final class WorktreeMode
{
    public const AUTHOR = 'author';

    public const REVIEW = 'review';

    public const FILENAME = 'worktree-mode';

    public const RELATIVE_PATH = '.ngramx/' . self::FILENAME;

    /**
     * Write the mode marker under $checkoutPath. Returns true on success.
     */
    public static function write(string $checkoutPath, string $mode): bool
    {
        $mode = self::normalize($mode);
        if ($mode === null) {
            return false;
        }

        $dir = rtrim($checkoutPath, '/\\') . DIRECTORY_SEPARATOR . '.ngramx';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $path = $dir . DIRECTORY_SEPARATOR . self::FILENAME;

        return @file_put_contents($path, $mode . "\n") !== false;
    }

    /**
     * Read the mode marker from $checkoutPath, or null when missing/invalid.
     */
    public static function read(string $checkoutPath): ?string
    {
        $path = rtrim($checkoutPath, '/\\') . DIRECTORY_SEPARATOR . self::RELATIVE_PATH;
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        return self::normalize(trim($raw));
    }

    /**
     * Walk up from $start looking for `.ngramx/worktree-mode`, stopping at the
     * VCS root so subdirectory emits still honour review gating.
     */
    public static function readWalkingUp(string $start): ?string
    {
        $dir = realpath($start);
        if ($dir === false) {
            $dir = rtrim($start, '/\\');
        }

        while (true) {
            $mode = self::read($dir);
            if ($mode !== null) {
                return $mode;
            }

            if (is_dir($dir . DIRECTORY_SEPARATOR . '.git') || is_file($dir . DIRECTORY_SEPARATOR . '.git')) {
                return null;
            }

            $parent = dirname($dir);
            if ($parent === $dir) {
                return null;
            }

            $dir = $parent;
        }
    }

    public static function normalize(string $mode): ?string
    {
        $mode = strtolower(trim($mode));

        return match ($mode) {
            self::AUTHOR, self::REVIEW => $mode,
            default => null,
        };
    }

    /**
     * Convert a ticket slug (`gig-5132`) into an issue key (`GIG-5132`).
     */
    public static function issueKeyFromSlug(string $slug): ?string
    {
        $slug = trim($slug);
        if (preg_match('/^([A-Za-z]+)-(\d+)/', $slug, $matches) !== 1) {
            return null;
        }

        return strtoupper($matches[1]) . '-' . $matches[2];
    }
}
