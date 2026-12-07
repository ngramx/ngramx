<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Update;

use Ngramx\Output\OutputFormatter;
use Ngramx\Update\HarnessUpdater;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class HarnessUpdaterTest extends TestCase
{
    private BufferedOutput $output;
    private OutputFormatter $formatter;

    protected function setUp(): void
    {
        $this->output = new BufferedOutput();
        $this->formatter = new OutputFormatter($this->output);
    }

    public function test_it_does_nothing_when_harness_is_not_installed(): void
    {
        $ran = false;
        $updater = new HarnessUpdater(
            static fn (): ?string => null,
            static function () use (&$ran): int {
                $ran = true;

                return 0;
            },
        );

        $this->assertFalse($updater->isInstalled());
        $this->assertTrue($updater->update($this->formatter, false));
        $this->assertFalse($ran);
        $this->assertSame('', $this->output->fetch());
    }

    public function test_it_runs_harness_update_when_installed(): void
    {
        $commands = [];
        $updater = $this->updater(0, $commands, "harness updated to 1.1.0\n");

        $this->assertTrue($updater->isInstalled());
        $this->assertTrue($updater->update($this->formatter, false));
        $this->assertSame([['/usr/bin/harness', 'update']], $commands);
        $this->assertStringContainsString('harness updated to 1.1.0', $this->output->fetch());
    }

    public function test_check_only_passes_check_flag(): void
    {
        $commands = [];
        $updater = $this->updater(0, $commands);

        $this->assertTrue($updater->update($this->formatter, true));
        $this->assertSame([['/usr/bin/harness', 'update', '--check']], $commands);
    }

    public function test_check_only_treats_exit_10_as_update_available(): void
    {
        $commands = [];
        $updater = $this->updater(10, $commands);

        $this->assertTrue($updater->update($this->formatter, true));
        $this->assertStringContainsString('Harness update available', $this->output->fetch());
    }

    public function test_it_reports_failure_when_harness_update_fails(): void
    {
        $commands = [];
        $updater = $this->updater(1, $commands, "install folder has local changes\n");

        $this->assertFalse($updater->update($this->formatter, false));
        $display = $this->output->fetch();
        $this->assertStringContainsString('install folder has local changes', $display);
        $this->assertStringContainsString('Harness update failed (exit status 1)', $display);
    }

    public function test_it_runs_as_the_invoking_user_under_sudo(): void
    {
        $commands = [];
        $updater = new HarnessUpdater(
            static fn (): string => '/home/kryten/.local/bin/harness',
            static function (array $command) use (&$commands): int {
                $commands[] = $command;

                return 0;
            },
            'kryten',
        );

        $this->assertTrue($updater->update($this->formatter, false));
        $this->assertSame(
            [['sudo', '-u', 'kryten', '-H', '/home/kryten/.local/bin/harness', 'update']],
            $commands,
        );
    }

    public function test_exit_10_is_a_failure_when_not_checking(): void
    {
        $commands = [];
        $updater = $this->updater(10, $commands);

        $this->assertFalse($updater->update($this->formatter, false));
    }

    /**
     * @param list<list<string>> $commands
     */
    private function updater(int $status, array &$commands, string $emit = ''): HarnessUpdater
    {
        return new HarnessUpdater(
            static fn (): string => '/usr/bin/harness',
            static function (array $command, callable $onOutput) use ($status, &$commands, $emit): int {
                $commands[] = $command;
                if ($emit !== '') {
                    $onOutput($emit);
                }

                return $status;
            },
        );
    }
}
