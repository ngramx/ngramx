<?php

declare(strict_types=1);

namespace Tests\Unit\Agents;

use Ngramx\Agents\AgentHooksSynchronizer;
use PHPUnit\Framework\TestCase;

class AgentHooksSynchronizerTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/ngramx_agent_hooks_' . uniqid('', true);
        mkdir($this->projectDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->projectDir);
    }

    public function test_installs_claude_and_cursor_hooks_idempotently(): void
    {
        $sync = new AgentHooksSynchronizer();

        $this->assertTrue($sync->sync($this->projectDir, ['claude', 'cursor']));
        $this->assertFalse($sync->sync($this->projectDir, ['claude', 'cursor']));

        $claude = json_decode((string) file_get_contents($this->projectDir . '/.claude/settings.local.json'), true);
        $cursor = json_decode((string) file_get_contents($this->projectDir . '/.cursor/hooks.json'), true);

        $this->assertIsArray($claude);
        $this->assertArrayHasKey('SessionStart', $claude['hooks']);
        $this->assertStringContainsString('ngramx linear hook session-start', $claude['hooks']['SessionStart'][0]['hooks'][0]['command']);

        $this->assertIsArray($cursor);
        $this->assertSame(1, $cursor['version']);
        $this->assertStringContainsString('ngramx linear hook stop', $cursor['hooks']['stop'][0]['command']);
    }

    public function test_preserves_unrelated_cursor_hooks(): void
    {
        mkdir($this->projectDir . '/.cursor', 0755, true);
        file_put_contents($this->projectDir . '/.cursor/hooks.json', json_encode([
            'version' => 1,
            'hooks' => [
                'stop' => [
                    ['command' => './my-custom-stop.sh'],
                ],
            ],
        ], JSON_PRETTY_PRINT));

        $sync = new AgentHooksSynchronizer();
        $sync->sync($this->projectDir, ['cursor']);

        $cursor = json_decode((string) file_get_contents($this->projectDir . '/.cursor/hooks.json'), true);
        $commands = array_map(
            static fn (array $entry): string => (string) ($entry['command'] ?? ''),
            $cursor['hooks']['stop'],
        );

        $this->assertContains('./my-custom-stop.sh', $commands);
        $this->assertTrue(count(array_filter(
            $commands,
            static fn (string $cmd): bool => str_contains($cmd, 'ngramx linear hook'),
        )) === 1);
    }

    public function test_skips_malformed_json_without_clobbering(): void
    {
        mkdir($this->projectDir . '/.claude', 0755, true);
        $path = $this->projectDir . '/.claude/settings.local.json';
        file_put_contents($path, '{not-json');

        $sync = new AgentHooksSynchronizer();
        $this->assertFalse($sync->sync($this->projectDir, ['claude']));
        $this->assertSame('{not-json', file_get_contents($path));
    }

    public function test_skips_json_array_without_clobbering(): void
    {
        mkdir($this->projectDir . '/.cursor', 0755, true);
        $path = $this->projectDir . '/.cursor/hooks.json';
        file_put_contents($path, "[{\"command\":\"./x.sh\"}]\n");

        $sync = new AgentHooksSynchronizer();
        $this->assertFalse($sync->sync($this->projectDir, ['cursor']));
        $this->assertSame("[{\"command\":\"./x.sh\"}]\n", file_get_contents($path));
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
