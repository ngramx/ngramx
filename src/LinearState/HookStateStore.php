<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * Durable local state for hook debounce, session activity, and once-per-branch work.started.
 *
 * Stored under `~/.cache/ngramx/hook-state.json` (or an injected path for tests).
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
        if (!is_file($this->path)) {
            return [];
        }

        $raw = @file_get_contents($this->path);
        if ($raw === false || $raw === '') {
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
     * @param array<string, mixed> $state
     */
    public function write(array $state): bool
    {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        return @file_put_contents($this->path, $json . "\n", LOCK_EX) !== false;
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
        $all = $this->read();
        $sessions = is_array($all['sessions'] ?? null) ? $all['sessions'] : [];
        $sessions[$sessionKey] = $data;
        $all['sessions'] = $sessions;
        $this->write($all);
    }

    public function mergeSession(string $sessionKey, array $patch): array
    {
        $session = array_merge($this->session($sessionKey), $patch);
        $this->putSession($sessionKey, $session);

        return $session;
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
        $all = $this->read();
        $announced = is_array($all['workStarted'] ?? null) ? $all['workStarted'] : [];
        $announced[$this->workStartedCacheKey($issueKey, $branch)] = gmdate('c');
        $all['workStarted'] = $announced;
        $this->write($all);
    }

    public function path(): string
    {
        return $this->path;
    }

    private function workStartedCacheKey(string $issueKey, string $branch): string
    {
        return strtoupper($issueKey) . ':' . $branch;
    }
}
