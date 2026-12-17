<?php

declare(strict_types=1);

namespace Ngramx\Agents;

/**
 * Merge-installs Claude Code and Cursor hooks that call `ngramx linear hook`.
 *
 * Never destructive: existing unrelated hooks are preserved; only entries whose
 * command contains `ngramx linear hook` are owned/replaced by Ngramx.
 */
final class AgentHooksSynchronizer
{
    public const COMMAND_MARKER = 'ngramx linear hook';

    /**
     * @param list<string> $hookTargets e.g. ['claude', 'cursor']
     * @return bool True when any file changed
     */
    public function sync(string $projectRoot, array $hookTargets): bool
    {
        $changed = false;
        $projectRoot = rtrim($projectRoot, '/\\');

        if (in_array('claude', $hookTargets, true)) {
            if ($this->syncClaudeHooks($projectRoot)) {
                $changed = true;
            }
        }

        if (in_array('cursor', $hookTargets, true)) {
            if ($this->syncCursorHooks($projectRoot)) {
                $changed = true;
            }
        }

        return $changed;
    }

    private function syncClaudeHooks(string $projectRoot): bool
    {
        $path = $projectRoot . '/.claude/settings.local.json';
        $existing = $this->readJsonObject($path);

        $desired = [
            'SessionStart' => $this->claudeMatcher('session-start'),
            'UserPromptSubmit' => $this->claudeMatcher('prompt'),
            'PostToolUse' => $this->claudeMatcher('tool'),
            'Notification' => $this->claudeMatcher('notification'),
            'Stop' => $this->claudeMatcher('stop'),
        ];

        $hooks = is_array($existing['hooks'] ?? null) ? $existing['hooks'] : [];
        $changed = false;

        foreach ($desired as $event => $entry) {
            $list = $this->asList($hooks[$event] ?? null);
            $filtered = $this->stripClaudeOwned($list);
            $filtered[] = $entry;
            if ($filtered !== ($hooks[$event] ?? null)) {
                $changed = true;
            }
            $hooks[$event] = $filtered;
        }

        if (!$changed && is_file($path)) {
            return false;
        }

        $existing['hooks'] = $hooks;

        return $this->writeJson($path, $existing);
    }

    private function syncCursorHooks(string $projectRoot): bool
    {
        $path = $projectRoot . '/.cursor/hooks.json';
        $existing = $this->readJsonObject($path);
        if (!isset($existing['version'])) {
            $existing['version'] = 1;
        }

        $desired = [
            'sessionStart' => [['command' => 'ngramx linear hook session-start --quiet']],
            'beforeSubmitPrompt' => [['command' => 'ngramx linear hook prompt --quiet']],
            'afterFileEdit' => [['command' => 'ngramx linear hook tool --modified --quiet']],
            'postToolUse' => [['command' => 'ngramx linear hook tool --quiet']],
            'stop' => [['command' => 'ngramx linear hook stop --quiet']],
        ];

        $hooks = is_array($existing['hooks'] ?? null) ? $existing['hooks'] : [];
        $changed = false;

        foreach ($desired as $event => $entries) {
            $list = $this->asList($hooks[$event] ?? null);
            $filtered = $this->stripCursorOwned($list);
            foreach ($entries as $entry) {
                $filtered[] = $entry;
            }
            if ($filtered !== ($hooks[$event] ?? null)) {
                $changed = true;
            }
            $hooks[$event] = $filtered;
        }

        if (!$changed && is_file($path)) {
            return false;
        }

        $existing['hooks'] = $hooks;

        return $this->writeJson($path, $existing);
    }

    /**
     * @return array{matcher?: string, hooks: list<array{type: string, command: string}>}
     */
    private function claudeMatcher(string $event): array
    {
        return [
            'hooks' => [
                [
                    'type' => 'command',
                    'command' => 'ngramx linear hook ' . $event . ' --quiet',
                ],
            ],
        ];
    }

    /**
     * @param list<mixed> $list
     * @return list<mixed>
     */
    private function stripClaudeOwned(array $list): array
    {
        $kept = [];
        foreach ($list as $entry) {
            if (!is_array($entry)) {
                $kept[] = $entry;
                continue;
            }
            if ($this->claudeEntryIsOwned($entry)) {
                continue;
            }
            $kept[] = $entry;
        }

        return $kept;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function claudeEntryIsOwned(array $entry): bool
    {
        $hooks = $entry['hooks'] ?? null;
        if (!is_array($hooks)) {
            return false;
        }

        foreach ($hooks as $hook) {
            if (!is_array($hook)) {
                continue;
            }
            $command = $hook['command'] ?? null;
            if (is_string($command) && str_contains($command, self::COMMAND_MARKER)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<mixed> $list
     * @return list<mixed>
     */
    private function stripCursorOwned(array $list): array
    {
        $kept = [];
        foreach ($list as $entry) {
            if (!is_array($entry)) {
                $kept[] = $entry;
                continue;
            }
            $command = $entry['command'] ?? null;
            if (is_string($command) && str_contains($command, self::COMMAND_MARKER)) {
                continue;
            }
            $kept[] = $entry;
        }

        return $kept;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonObject(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            // Malformed existing file — do not clobber; caller skips write when unchanged.
            return ['_ngramx_parse_failed' => true];
        }

        // Only plain objects (or empty {}) are mergeable. JSON arrays / scalars
        // must not be overwritten with an object-shaped config.
        if (!is_array($decoded)) {
            return ['_ngramx_parse_failed' => true];
        }

        if ($decoded !== [] && array_is_list($decoded)) {
            return ['_ngramx_parse_failed' => true];
        }

        return $decoded;
    }

    /**
     * @return list<mixed>
     */
    private function asList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_is_list($value) ? $value : array_values($value);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function writeJson(string $path, array $data): bool
    {
        if (($data['_ngramx_parse_failed'] ?? false) === true) {
            return false;
        }

        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        $existing = is_file($path) ? (string) file_get_contents($path) : '';
        $next = $json . "\n";
        if ($existing === $next) {
            return false;
        }

        return @file_put_contents($path, $next) !== false;
    }
}
