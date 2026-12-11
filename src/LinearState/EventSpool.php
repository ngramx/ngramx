<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * Append-only JSONL spool for Linear state events that failed to POST
 * (offline / laptop sleep). Flush rewrites the file with only still-pending rows.
 *
 * Dedupes by `eventId` so retries do not storm the server. All mutations take
 * an exclusive lock so concurrent emit/flush cannot erase each other's rows.
 */
final class EventSpool
{
    public function __construct(
        private readonly string $path,
    ) {
    }

    public static function defaultPath(StateConfig $config): self
    {
        return new self($config->cacheDirectory() . '/linear-events.jsonl');
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @param array<string, mixed> $event
     */
    public function enqueue(array $event): bool
    {
        return (bool) $this->withLock(function () use ($event): bool {
            return $this->enqueueUnlocked($event);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return $this->withLock(function (): array {
            return $this->readAllUnlocked();
        });
    }

    /**
     * Atomically read and clear the spool (for flush-outside-lock posting).
     *
     * @return list<array<string, mixed>>
     */
    public function drain(): array
    {
        return $this->withLock(function (): array {
            $pending = $this->readAllUnlocked();
            $this->replaceUnlocked([]);

            return $pending;
        });
    }

    /**
     * Replace the spool with $remaining (empty list deletes the file).
     *
     * @param list<array<string, mixed>> $remaining
     */
    public function replace(array $remaining): bool
    {
        return (bool) $this->withLock(function () use ($remaining): bool {
            return $this->replaceUnlocked($remaining);
        });
    }

    /**
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public function withLock(callable $callback): mixed
    {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $callback();
        }

        $lockPath = $this->path . '.lock';
        $handle = @fopen($lockPath, 'c+');
        if ($handle === false) {
            return $callback();
        }

        try {
            flock($handle, LOCK_EX);

            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param array<string, mixed> $event
     */
    private function enqueueUnlocked(array $event): bool
    {
        $eventId = isset($event['eventId']) && is_string($event['eventId']) ? $event['eventId'] : '';
        if ($eventId === '') {
            return false;
        }

        foreach ($this->readAllUnlocked() as $existing) {
            if (($existing['eventId'] ?? null) === $eventId) {
                return true;
            }
        }

        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $line = json_encode($event, JSON_UNESCAPED_SLASHES);
        if ($line === false) {
            return false;
        }

        return @file_put_contents($this->path, $line . "\n", FILE_APPEND | LOCK_EX) !== false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readAllUnlocked(): array
    {
        if (!is_file($this->path)) {
            return [];
        }

        $raw = @file_get_contents($this->path);
        if ($raw === false || $raw === '') {
            return [];
        }

        $events = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            try {
                $decoded = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable) {
                continue;
            }

            if (is_array($decoded) && isset($decoded['eventId']) && is_string($decoded['eventId'])) {
                $events[] = $decoded;
            }
        }

        return $events;
    }

    /**
     * @param list<array<string, mixed>> $remaining
     */
    private function replaceUnlocked(array $remaining): bool
    {
        if ($remaining === []) {
            if (is_file($this->path)) {
                return @unlink($this->path);
            }

            return true;
        }

        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $body = '';
        foreach ($remaining as $event) {
            $line = json_encode($event, JSON_UNESCAPED_SLASHES);
            if ($line === false) {
                continue;
            }
            $body .= $line . "\n";
        }

        return @file_put_contents($this->path, $body, LOCK_EX) !== false;
    }
}
