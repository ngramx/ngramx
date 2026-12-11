<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

use Symfony\Component\Process\Process;
use Throwable;

/**
 * Resolves Linear state-machine URL / token / workspace id for local emits.
 *
 * Precedence for the token: `NGRAMX_STATE_TOKEN` env → `~/.config/ngramx/config.json`
 * → `op://` via a fast (≤2s) `op read` (never the 60s OpSecretReader path).
 */
final class StateConfig
{
    public const DEFAULT_URL = 'https://cortex.coder.gigabyte.software/api/linear-state/events';

    private const OP_READ_TIMEOUT_SECONDS = 2.0;

    /** @var (callable(string): string)|null */
    private $opReader;

    private ?TokenResolution $cachedToken = null;

    /**
     * @param (callable(string): string)|null $opReader
     */
    public function __construct(
        private readonly ?string $homeDirectory = null,
        ?callable $opReader = null,
        private readonly ?string $envToken = null,
        private readonly ?string $envUrl = null,
        private readonly ?string $envWorkspaceId = null,
    ) {
        $this->opReader = $opReader;
    }

    public static function fromEnvironment(?string $home = null): self
    {
        return new self(homeDirectory: $home);
    }

    public function eventsUrl(): string
    {
        $fromEnv = $this->envOrGetenv($this->envUrl, 'NGRAMX_STATE_URL');
        if ($fromEnv !== null && $fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }

        $fromFile = $this->configValue('stateUrl') ?? $this->configValue('NGRAMX_STATE_URL');
        if (is_string($fromFile) && $fromFile !== '') {
            return rtrim($fromFile, '/');
        }

        return self::DEFAULT_URL;
    }

    public function historyUrl(string $issueKey): string
    {
        $base = preg_replace('#/events$#', '', $this->eventsUrl()) ?? $this->eventsUrl();

        return rtrim($base, '/') . '/history/' . rawurlencode(strtoupper($issueKey));
    }

    /**
     * Bearer token when resolution succeeded; null for unset or failed resolve.
     * Prefer {@see resolveToken()} when callers must distinguish those cases.
     */
    public function token(): ?string
    {
        $resolved = $this->resolveToken();

        return $resolved->isOk() ? $resolved->token : null;
    }

    /**
     * Distinguish unset token (rollout soft-skip) from a failed op:// lookup
     * (spool and retry later). Cached for the lifetime of this config instance
     * so flush + post do not re-prompt `op`.
     */
    public function resolveToken(): TokenResolution
    {
        if ($this->cachedToken !== null) {
            return $this->cachedToken;
        }

        $fromEnv = $this->envOrGetenv($this->envToken, 'NGRAMX_STATE_TOKEN');
        if ($fromEnv !== null && $fromEnv !== '') {
            return $this->cachedToken = $this->resolveSecretValue($fromEnv);
        }

        $fromFile = $this->configValue('stateToken') ?? $this->configValue('NGRAMX_STATE_TOKEN');
        if (is_string($fromFile) && $fromFile !== '') {
            return $this->cachedToken = $this->resolveSecretValue($fromFile);
        }

        return $this->cachedToken = TokenResolution::unset();
    }

    public function workspaceId(): ?string
    {
        $fromEnv = $this->envOrGetenv($this->envWorkspaceId, 'NGRAMX_STATE_WORKSPACE_ID');
        if ($fromEnv !== null && $fromEnv !== '') {
            return $fromEnv;
        }

        $fromFile = $this->configValue('stateWorkspaceId') ?? $this->configValue('NGRAMX_STATE_WORKSPACE_ID');
        if (is_string($fromFile) && $fromFile !== '') {
            return $fromFile;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function loadUserConfig(): array
    {
        $path = $this->userConfigPath();
        if ($path === null || !is_file($path)) {
            return [];
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    public function userConfigPath(): ?string
    {
        $home = $this->resolveHome();
        if ($home === null) {
            return null;
        }

        // When a home directory is injected (tests), stay under that tree and
        // ignore XDG_* so CI's XDG_CONFIG_HOME cannot leak into fixtures.
        if ($this->homeDirectory === null || $this->homeDirectory === '') {
            $xdg = getenv('XDG_CONFIG_HOME');
            if (is_string($xdg) && $xdg !== '') {
                return rtrim($xdg, '/\\') . '/ngramx/config.json';
            }
        }

        return rtrim($home, '/\\') . '/.config/ngramx/config.json';
    }

    public function cacheDirectory(): string
    {
        if ($this->homeDirectory === null || $this->homeDirectory === '') {
            $xdg = getenv('XDG_CACHE_HOME');
            if (is_string($xdg) && $xdg !== '') {
                return rtrim($xdg, '/\\') . '/ngramx';
            }
        }

        $home = $this->resolveHome() ?? sys_get_temp_dir();

        return rtrim($home, '/\\') . '/.cache/ngramx';
    }

    private function configValue(string $key): mixed
    {
        $config = $this->loadUserConfig();

        return $config[$key] ?? null;
    }

    private function resolveSecretValue(string $value): TokenResolution
    {
        if (!str_starts_with($value, 'op://')) {
            return TokenResolution::ok($value);
        }

        try {
            $reader = $this->opReader ?? $this->fastOpRead(...);
            $resolved = $reader($value);

            return $resolved !== '' ? TokenResolution::ok($resolved) : TokenResolution::failed();
        } catch (Throwable) {
            return TokenResolution::failed();
        }
    }

    /**
     * Fast-fail op read so hooks never wait on interactive unlock / 60s timeouts.
     */
    private function fastOpRead(string $reference): string
    {
        $process = new Process(['op', 'read', $reference]);
        $process->setTimeout(self::OP_READ_TIMEOUT_SECONDS);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \RuntimeException('op read failed');
        }

        $value = trim($process->getOutput());
        if ($value === '') {
            throw new \RuntimeException('op read returned empty');
        }

        return $value;
    }

    private function envOrGetenv(?string $injected, string $name): ?string
    {
        if ($injected !== null) {
            return $injected;
        }

        $value = getenv($name);

        return is_string($value) ? $value : null;
    }

    private function resolveHome(): ?string
    {
        if ($this->homeDirectory !== null && $this->homeDirectory !== '') {
            return $this->homeDirectory;
        }

        foreach (['HOME', 'USERPROFILE'] as $var) {
            $value = getenv($var);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
