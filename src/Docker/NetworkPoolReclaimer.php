<?php

declare(strict_types=1);

namespace Ngramx\Docker;

use Symfony\Component\Process\Process;

/**
 * Recover from Docker running out of bridge-network subnets.
 *
 * Docker's default address pools (172.17-31.0.0/16 plus 192.168.0.0/16 split
 * into /20s) hold only ~31 bridge networks. Every compose project creates at
 * least one, and networks outlive their containers whenever a stack is torn
 * down by anything other than `docker compose down`: a worktree removed via
 * the Claude WorktreeRemove hook, `docker container prune`, Docker Desktop
 * resets, other tools. Once the pool is full, `docker compose up` fails with
 * "all predefined address pools have been fully subnetted" even though most
 * of those networks have no containers at all.
 *
 * `docker network prune` removes only networks no container (running *or*
 * stopped) references, and compose recreates a project's network on its next
 * `up`, so pruning and retrying once is safe.
 */
class NetworkPoolReclaimer
{
    public const EXHAUSTED_MARKER = 'all predefined address pools have been fully subnetted';

    /** @var callable(list<string>): array{0: int, 1: string} */
    private $runner;

    /**
     * @param (callable(list<string>): array{0: int, 1: string})|null $runner
     *        Runs a command and returns [exitCode, stdout]. Injectable for tests.
     */
    public function __construct(?callable $runner = null)
    {
        $this->runner = $runner ?? static function (array $command): array {
            $process = new Process($command);
            $process->setTimeout(60);
            $process->run();

            return [$process->getExitCode() ?? 1, $process->getOutput()];
        };
    }

    public static function isPoolExhausted(string $composeOutput): bool
    {
        return str_contains($composeOutput, self::EXHAUSTED_MARKER);
    }

    /**
     * Prune unused Docker networks.
     *
     * @return list<string> Names of the networks removed (empty when the prune
     *                      failed or there was nothing to remove).
     */
    public function reclaim(): array
    {
        [$exit, $output] = ($this->runner)(['docker', 'network', 'prune', '--force']);
        if ($exit !== 0) {
            return [];
        }

        // Output: "Deleted Networks:\nfoo_default\nbar_net\n" (or nothing).
        $removed = [];
        foreach (preg_split('/\R/', trim($output)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_ends_with($line, ':')) {
                continue;
            }
            $removed[] = $line;
        }

        return $removed;
    }

    /**
     * Guidance appended to the error when pruning did not free enough room.
     */
    public static function remediationHint(): string
    {
        return <<<'HINT'
Docker has run out of subnets for new networks. ngramx pruned unused networks but
there is still no room. Either stop stacks you no longer need
(`ngramx worktree --cleanup`, `docker compose down`), or give Docker a larger pool
of smaller subnets in its daemon config (Docker Desktop: Settings > Docker Engine;
Linux: /etc/docker/daemon.json), then restart Docker:

  "default-address-pools": [
    { "base": "172.17.0.0/12", "size": 24 },
    { "base": "192.168.0.0/16", "size": 24 }
  ]
HINT;
    }
}
