<?php

declare(strict_types=1);

namespace Ngramx\Agents;

use Ngramx\Git\GitExcludeManager;

/**
 * Append-only install of git `post-commit` / `pre-push` hooks for work.started.
 *
 * Uses `# ngramx-linear-begin/end` markers so unrelated hook content is never
 * overwritten. Shared across linked worktrees via the common git dir.
 */
final class GitHooksInstaller
{
    public const BEGIN = '# ngramx-linear-begin';

    public const END = '# ngramx-linear-end';

    public function __construct(
        private readonly GitExcludeManager $gitExclude = new GitExcludeManager(),
    ) {
    }

    /**
     * @return bool True when any hook file changed
     */
    public function install(string $projectRoot): bool
    {
        $commonGitDir = $this->gitExclude->resolveCommonGitDir($projectRoot);
        if ($commonGitDir === null) {
            return false;
        }

        $hooksDir = $commonGitDir . '/hooks';
        if (!is_dir($hooksDir) && !@mkdir($hooksDir, 0755, true) && !is_dir($hooksDir)) {
            return false;
        }

        $changed = false;
        foreach (['post-commit', 'pre-push'] as $hook) {
            if ($this->ensureHook($hooksDir . '/' . $hook)) {
                $changed = true;
            }
        }

        return $changed;
    }

    private function ensureHook(string $path): bool
    {
        $block = $this->block();
        $existing = is_file($path) ? (string) file_get_contents($path) : '';

        if ($existing === '') {
            $contents = "#!/bin/sh\n" . $block;
            if (@file_put_contents($path, $contents) === false) {
                return false;
            }
            $this->makeExecutable($path);

            return true;
        }

        $pattern = '/' . preg_quote(self::BEGIN, '/') . '.*?' . preg_quote(self::END, '/') . '\R?/s';
        if (preg_match($pattern, $existing) === 1) {
            $replaced = preg_replace($pattern, rtrim($block) . "\n", $existing, 1);
            if (!is_string($replaced) || $replaced === $existing) {
                return false;
            }
            if (@file_put_contents($path, $replaced) === false) {
                return false;
            }
            $this->makeExecutable($path);

            return true;
        }

        $prefix = str_ends_with($existing, "\n") ? $existing : $existing . "\n";
        if (@file_put_contents($path, $prefix . "\n" . $block) === false) {
            return false;
        }
        $this->makeExecutable($path);

        return true;
    }

    private function block(): string
    {
        return implode("\n", [
            self::BEGIN,
            '# Emit work.started once per ticket branch (honours .ngramx/worktree-mode).',
            'if command -v ngramx >/dev/null 2>&1; then',
            '  root="$(git rev-parse --show-toplevel 2>/dev/null || pwd)"',
            '  ngramx linear hook work-started --cwd "$root" --source ngramx-git-hook --quiet >/dev/null 2>&1 || true',
            'fi',
            self::END,
            '',
        ]);
    }

    private function makeExecutable(string $path): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return;
        }

        @chmod($path, 0755);
    }
}
