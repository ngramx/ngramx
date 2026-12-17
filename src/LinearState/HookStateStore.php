<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * Durable local state for hook debounce, session activity, and once-per-branch work.started.
 *
 * Stored under `~/.cache/ngramx/hook-state.json` (or an injected path for tests).
 * All mutations take an exclusive flock around the full read-modify-write cycle.
 */
final class HookStateStore
{
    public const STOP_GRACE_SECONDS = 75;

    public const TRIVIAL_TURN_SECONDS = 10;

    public function __construct(
        private readonly string $path,
    ) {
    }

    public static function defaultPath(?StateConfig $config = null): self
    {
        $config ??= StateConfig::fromEnvironment();
        $dir = $config->cacheDirectory();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return new self($dir . DIRECTORY_SEPARATOR . 'hook-state.json');
    }

    /**
     * @return array<string, mixed>
     */
    public function read(): array
    {
        return $this->withLock(function ($fp): array {
            return $this->decodeLocked($fp);
        });
    }

    /**
     * @param array<string, mixed> $state
     */
    public function write(array $state): bool
    {
        return $this->withLock(function ($fp) use ($state): bool {
            return $this->encodeLocked($fp, $state);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function session(string $sessionKey): array
    {
        $all = $this->read();
        $sessions = is_array($all['sessions'] ?? null) ? $all['sessions'] : [];
        $session = $sessions[$sessionKey] ?? null;

        return is_array($session) ? $session : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function putSession(string $sessionKey, array $data): void
    {
        $this->mutate(function (array $all) use ($sessionKey, $data): array {
            $sessions = is_array($all['sessions'] ?? null) ? $all['sessions'] : [];
            $sessions[$sessionKey] = $data;
            $all['sessions'] = $sessions;

            return $all;
        });
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    public function mergeSession(string $sessionKey, array $patch): array
    {
        $merged = [];
        $this->mutate(function (array $all) use ($sessionKey, $patch, &$merged): array {
            $sessions = is_array($all['sessions'] ?? null) ? $all['sessions'] : [];
            $current = is_array($sessions[$sessionKey] ?? null) ? $sessions[$sessionKey] : [];
            $merged = array_merge($current, $patch);
            $sessions[$sessionKey] = $merged;
            $all['sessions'] = $sessions;

            return $all;
        });

        return $merged;
    }

    /**
     * Clear pendingStopAt only when it still matches $expected (compare-and-swap).
     * Returns the session snapshot when cleared, or null when another writer won.
     *
     * @return array<string, mixed>|null
     */
    public function claimPendingStop(string $sessionKey, string $expected): ?array
    {
        $claimed = null;
        $this->mutate(function (array $all) use ($sessionKey, $expected, &$claimed): array {
            $sessions = is_array($all['sessions'] ?? null) ? $all['sessions'] : [];
            $session = is_array($sessions[$sessionKey] ?? null) ? $sessions[$sessionKey] : [];
            $pending = $session['pendingStopAt'] ?? null;
            if ($pending !== $expected) {
                return $all;
            }

            // Only clear the pending marker here. Leave leaseActive until after
            // agent.finished emits so a concurrent prompt cannot mint a new lease
            // that this finish would then release.
            $session['pendingStopAt'] = null;
            $sessions[$sessionKey] = $session;
            $all['sessions'] = $sessions;
            $claimed = $session;

            return $all;
        });

        return $claimed;
    }

    public function hasAnnouncedWork(string $issueKey, string $branch): bool
    {
        $all = $this->read();
        $announced = is_array($all['workStarted'] ?? null) ? $all['workStarted'] : [];
        $key = $this->workStartedCacheKey($issueKey, $branch);

        return isset($announced[$key]);
    }

    public function markWorkAnnounced(string $issueKey, string $branch): void
    {
        $this->mutate(function (array $all) use ($issueKey, $branch): array {
            $announced = is_array($all['workStarted'] ?? null) ? $all['workStarted'] : [];
            $announced[$this->workStartedCacheKey($issueKey, $branch)] = gmdate('c');
            $all['workStarted'] = $announced;

            return $all;
        });
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $mutator
     */
    private function mutate(callable $mutator): void
    {
        $this->withLock(function ($fp) use ($mutator): bool {
            $all = $this->decodeLocked($fp);
            $next = $mutator($all);

            return $this->encodeLocked($fp, $next);
        });
    }

    /**
     * @template T
     * @param callable(resource): T $callback
     * @return T
     */
    private function withLock(callable $callback): mixed
    {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create hook state directory');
        }

        $fp = @fopen($this->path, 'c+');
        if ($fp === false) {
            throw new \RuntimeException('Unable to open hook state store');
        }

        try {
            flock($fp, LOCK_EX);

            return $callback($fp);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * @param resource $fp
     * @return array<string, mixed>
     */
    private function decodeLocked($fp): array
    {
        rewind($fp);
        $raw = stream_get_contents($fp);
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param resource $fp
     * @param array<string, mixed> $state
     */
    private function encodeLocked($fp, array $state): bool
    {
        $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        rewind($fp);
        ftruncate($fp, 0);
        $written = fwrite($fp, $json . "\n");
        fflush($fp);

        return $written !== false;
    }

    private function workStartedCacheKey(string $issueKey, string $branch): string
    {
        return strtoupper($issueKey) . ':' . $branch;
    }
}
