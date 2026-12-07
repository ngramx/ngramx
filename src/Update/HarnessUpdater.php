<?php

declare(strict_types=1);

namespace Ngramx\Update;

use Ngramx\Output\OutputFormatter;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Updates the Gigabyte Harness (the `harness` tmux tool) when it is installed.
 *
 * The harness owns its own versioning and update logic, so this only locates
 * the binary and delegates to `harness update [--check]`.
 */
class HarnessUpdater
{
    private const BINARY = 'harness';

    /** `harness update --check` exits with this status when a newer release exists. */
    private const EXIT_UPDATE_AVAILABLE = 10;

    private const TIMEOUT_SECONDS = 300;

    /** @var callable(): ?string */
    private $locate;

    /** @var callable(list<string>, callable(string): void): int */
    private $run;

    /** The user the harness belongs to when we are running as root via sudo, otherwise null. */
    private ?string $runAsUser;

    /**
     * @param (callable(): ?string)|null $locate Returns the harness path, or null when not installed.
     * @param (callable(list<string>, callable(string): void): int)|null $run Runs a command, streams output to the callback, returns the exit status.
     * @param string|null $runAsUser Run the harness as this user via sudo. Defaults to the invoking user when running as root under sudo.
     */
    public function __construct(?callable $locate = null, ?callable $run = null, ?string $runAsUser = null)
    {
        $this->runAsUser = $runAsUser ?? self::detectSudoUser();
        $user = $this->runAsUser;
        $this->locate = $locate ?? static fn (): ?string => (new ExecutableFinder())->find(self::BINARY, null, self::userBinDirs($user));
        $this->run = $run ?? static function (array $command, callable $onOutput): int {
            $process = new Process($command);
            $process->setTimeout(self::TIMEOUT_SECONDS);
            $process->run(static function (string $type, string $buffer) use ($onOutput): void {
                $onOutput($buffer);
            });

            return $process->getExitCode() ?? 1;
        };
    }

    /**
     * The harness is a per-user install (~/.local/bin), so when `sudo ngramx update`
     * runs as root we must look in, and run as, the invoking user instead.
     */
    private static function detectSudoUser(): ?string
    {
        $user = getenv('SUDO_USER');
        if (!is_string($user) || $user === '' || $user === 'root') {
            return null;
        }
        if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
            return null;
        }

        return $user;
    }

    /**
     * @return list<string>
     */
    private static function userBinDirs(?string $user): array
    {
        if ($user === null || !function_exists('posix_getpwnam')) {
            return [];
        }
        $info = posix_getpwnam($user);
        if ($info === false) {
            return [];
        }

        return [$info['dir'] . '/.local/bin', $info['dir'] . '/bin'];
    }

    public function isInstalled(): bool
    {
        return ($this->locate)() !== null;
    }

    /**
     * @return bool false when the harness update failed; true otherwise (including not installed)
     */
    public function update(OutputFormatter $formatter, bool $checkOnly): bool
    {
        $path = ($this->locate)();
        if ($path === null) {
            return true;
        }

        $formatter->section('Gigabyte Harness');

        $command = [$path, 'update'];
        if ($checkOnly) {
            $command[] = '--check';
        }
        if ($this->runAsUser !== null) {
            $command = ['sudo', '-u', $this->runAsUser, '-H', ...$command];
        }

        $status = ($this->run)($command, static function (string $buffer) use ($formatter): void {
            foreach (preg_split('/\R/', rtrim($buffer)) ?: [] as $line) {
                $formatter->info($line);
            }
        });

        if ($status === 0) {
            return true;
        }

        if ($checkOnly && $status === self::EXIT_UPDATE_AVAILABLE) {
            $formatter->warning('Harness update available');
            $formatter->info('Run without --check to install the update');

            return true;
        }

        $formatter->error("Harness update failed (exit status $status)");

        return false;
    }
}
