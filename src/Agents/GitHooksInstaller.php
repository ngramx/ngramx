<?php

declare(strict_types=1);

namespace Ngramx\Agents;

use Ngramx\Git\GitExcludeManager;
use Symfony\Component\Process\Process;

/**
 * Install of git `post-commit` / `pre-push` hooks for work.started.
 *
 * Uses `# ngramx-linear-begin/end` markers. The ngramx block is **prepended**
 * after the shebang so it always runs, and never becomes the last command
 * (preserving an existing hook's exit status). Non-shell hooks are left alone.
 * Respects `core.hooksPath` via `git rev-parse --git-path hooks`.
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
        $hooksDir = $this->resolveHooksDir($projectRoot);
        if ($hooksDir === null) {
            return false;
        }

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

    private function resolveHooksDir(string $projectRoot): ?string
    {
        $process = new Process(['git', 'rev-parse', '--git-path', 'hooks'], $projectRoot);
        $process->setTimeout(10);
        $process->run();

        if ($process->isSuccessful()) {
            $path = trim($process->getOutput());
            if ($path !== '') {
                if (!$this->isAbsolutePath($path)) {
                    $path = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . $path;
                }
                $resolved = realpath($path);

                return $resolved !== false ? $resolved : $path;
            }
        }

        $commonGitDir = $this->gitExclude->resolveCommonGitDir($projectRoot);
        if ($commonGitDir === null) {
            return null;
        }

        return $commonGitDir . '/hooks';
    }

    private function ensureHook(string $path): bool
    {
        $block = $this->block();
        $existed = is_file($path);
        $existing = $existed ? (string) file_get_contents($path) : '';

        if (!$existed) {
            $contents = "#!/bin/sh\n" . $block;
            if (@file_put_contents($path, $contents) === false) {
                return false;
            }
            $this->makeExecutable($path);

            return true;
        }

        // Existing empty file: write content but never chmod (was inert).
        if (trim($existing) === '') {
            $contents = "#!/bin/sh\n" . $block;
            if (@file_put_contents($path, $contents) === false) {
                return false;
            }

            return true;
        }

        if (!$this->isShellHook($existing)) {
            // Do not inject a shell fragment into Python/Ruby/etc. hooks.
            return false;
        }

        $without = $this->stripOwnedBlock($existing);
        $next = $this->prependBlock($without, $block);
        if ($next === $existing) {
            return false;
        }

        if (@file_put_contents($path, $next) === false) {
            return false;
        }

        // Never chmod an existing hook — that would activate previously inert files.
        return true;
    }

    private function isShellHook(string $contents): bool
    {
        $firstLine = preg_split('/\R/', $contents, 2)[0] ?? '';
        if ($firstLine === '' || !str_starts_with($firstLine, '#!')) {
            // No shebang — Git runs via sh; safe to treat as shell.
            return true;
        }

        // Accept common shell interpreters (bin + usr/bin, env wrappers, zsh/dash/ash/…).
        return (bool) preg_match(
            '~^#!\s*(?:/usr/bin/env\s+)?(?:/?(?:usr/)?bin/)?(?:ba|da|k|a|z|fi|posa|tc)?sh\b~i',
            $firstLine,
        );
    }

    private function stripOwnedBlock(string $existing): string
    {
        $pattern = '/' . preg_quote(self::BEGIN, '/') . '.*?' . preg_quote(self::END, '/') . '\R?/s';
        $stripped = preg_replace($pattern, '', $existing, 1);

        return is_string($stripped) ? $stripped : $existing;
    }

    private function prependBlock(string $existing, string $block): string
    {
        $lines = preg_split('/\R/', $existing) ?: [];
        if ($lines !== [] && str_starts_with((string) $lines[0], '#!')) {
            $shebang = array_shift($lines);
            $rest = implode("\n", $lines);
            if ($rest !== '' && !str_ends_with($rest, "\n")) {
                $rest .= "\n";
            }

            return $shebang . "\n" . rtrim($block) . "\n" . $rest;
        }

        $body = str_ends_with($existing, "\n") ? $existing : $existing . "\n";

        return rtrim($block) . "\n" . $body;
    }

    private function block(): string
    {
        return implode("\n", [
            self::BEGIN,
            '# Emit work.started once per ticket branch (honours .ngramx/worktree-mode).',
            '# Prepended so it always runs and never overrides the original hook exit code.',
            'if command -v ngramx >/dev/null 2>&1; then',
            '  root="$(git rev-parse --show-toplevel 2>/dev/null || pwd)"',
            '  # </dev/null so pre-push ref lines on stdin remain for the original hook / LFS.',
            '  ngramx linear hook work-started --cwd "$root" --source ngramx-git-hook --quiet </dev/null >/dev/null 2>&1 || true',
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

    private function isAbsolutePath(string $path): bool
    {
        if (str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            return true;
        }

        return (bool) preg_match('#^[A-Za-z]:[\\\\/]#', $path);
    }
}
