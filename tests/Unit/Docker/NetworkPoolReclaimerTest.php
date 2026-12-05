<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Docker;

use Ngramx\Docker\NetworkPoolReclaimer;
use PHPUnit\Framework\TestCase;

class NetworkPoolReclaimerTest extends TestCase
{
    public function test_detects_pool_exhaustion_in_compose_output(): void
    {
        $stderr = "Network ngramx-gift-39-giftaco_bagisto Error Error response from daemon: "
            . "all predefined address pools have been fully subnetted\n";

        $this->assertTrue(NetworkPoolReclaimer::isPoolExhausted($stderr));
        $this->assertFalse(NetworkPoolReclaimer::isPoolExhausted('port is already allocated'));
    }

    public function test_reclaim_prunes_unused_networks_and_returns_their_names(): void
    {
        $commands = [];
        $reclaimer = new NetworkPoolReclaimer(function (array $command) use (&$commands): array {
            $commands[] = $command;

            return [0, "Deleted Networks:\nold-worktree_default\ncortex_cortex-network\n"];
        });

        $this->assertSame(['old-worktree_default', 'cortex_cortex-network'], $reclaimer->reclaim());
        $this->assertSame([['docker', 'network', 'prune', '--force']], $commands);
    }

    public function test_reclaim_returns_empty_when_nothing_was_pruned(): void
    {
        $reclaimer = new NetworkPoolReclaimer(fn (array $command): array => [0, '']);

        $this->assertSame([], $reclaimer->reclaim());
    }

    public function test_reclaim_returns_empty_when_prune_fails(): void
    {
        $reclaimer = new NetworkPoolReclaimer(fn (array $command): array => [1, "Deleted Networks:\nfoo\n"]);

        $this->assertSame([], $reclaimer->reclaim());
    }
}
