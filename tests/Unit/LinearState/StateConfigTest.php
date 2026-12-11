<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use Ngramx\LinearState\StateConfig;
use Ngramx\LinearState\TokenResolution;
use PHPUnit\Framework\TestCase;

class StateConfigTest extends TestCase
{
    private string $home;

    protected function setUp(): void
    {
        $this->home = sys_get_temp_dir() . '/ngramx-state-config-' . uniqid('', true);
        mkdir($this->home . '/.config/ngramx', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->home);
    }

    public function test_default_events_url(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 't',
            envUrl: '',
        );

        $this->assertSame(StateConfig::DEFAULT_URL, $config->eventsUrl());
    }

    public function test_reads_token_from_user_config_json(): void
    {
        file_put_contents(
            $this->home . '/.config/ngramx/config.json',
            json_encode(['stateToken' => 'from-file', 'stateUrl' => 'https://example.test/api/linear-state/events'])
        );

        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: '',
            envUrl: '',
        );

        $this->assertSame('from-file', $config->token());
        $this->assertSame('https://example.test/api/linear-state/events', $config->eventsUrl());
    }

    public function test_env_token_wins_over_file(): void
    {
        file_put_contents(
            $this->home . '/.config/ngramx/config.json',
            json_encode(['stateToken' => 'from-file'])
        );

        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'from-env',
            envUrl: '',
        );

        $this->assertSame('from-env', $config->token());
    }

    public function test_resolves_op_reference_via_injected_reader(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'op://Vault/item/credential',
            opReader: static fn (string $ref): string => 'resolved-' . $ref,
        );

        $this->assertSame('resolved-op://Vault/item/credential', $config->token());
        $this->assertTrue($config->resolveToken()->isOk());
    }

    public function test_failed_op_resolve_is_distinct_from_unset(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'op://Vault/item/credential',
            opReader: static function (): string {
                throw new \RuntimeException('op unavailable');
            },
        );

        $resolved = $config->resolveToken();
        $this->assertSame(TokenResolution::FAILED, $resolved->status);
        $this->assertNull($config->token());
    }

    public function test_injected_home_ignores_xdg_config_home(): void
    {
        $previous = getenv('XDG_CONFIG_HOME');
        putenv('XDG_CONFIG_HOME=' . sys_get_temp_dir() . '/other-xdg-' . uniqid('', true));

        try {
            file_put_contents(
                $this->home . '/.config/ngramx/config.json',
                json_encode(['stateToken' => 'from-injected-home'])
            );

            $config = new StateConfig(
                homeDirectory: $this->home,
                envToken: '',
                envUrl: '',
            );

            $this->assertSame('from-injected-home', $config->token());
            $this->assertSame(
                $this->home . '/.config/ngramx/config.json',
                $config->userConfigPath()
            );
        } finally {
            if ($previous === false) {
                putenv('XDG_CONFIG_HOME');
            } else {
                putenv('XDG_CONFIG_HOME=' . $previous);
            }
        }
    }

    public function test_history_url_strips_events_suffix(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envUrl: 'https://example.test/api/linear-state/events',
        );

        $this->assertSame(
            'https://example.test/api/linear-state/history/GIG-1',
            $config->historyUrl('gig-1')
        );
    }

    private function removeDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $child = $path . '/' . $entry;
            is_dir($child) ? $this->removeDirectory($child) : @unlink($child);
        }

        @rmdir($path);
    }
}
