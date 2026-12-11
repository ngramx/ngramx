<?php

declare(strict_types=1);

namespace Ngramx\Command\Linear;

use Ngramx\LinearState\EventEmitter;
use Ngramx\LinearState\WorktreeMode;
use Ngramx\Output\OutputFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `ngramx linear emit <event> <ticket>` — POST a fact event to the state machine.
 *
 * Always soft-fails (exit 0) so hooks and harness never block on network.
 */
class EmitCommand extends Command
{
    public function __construct(
        private readonly ?EventEmitter $emitter = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('linear:emit')
            ->setDescription('Emit a Linear state-machine event (non-blocking; soft-skips without a token)')
            ->setHelp(<<<'HELP'
Posts an event to the central Linear state machine (cortex-coder).

  <info>ngramx linear emit work.started GIG-5132</info>
  <info>ngramx linear emit agent.started GIG-5132 --claim</info>

Token: <comment>NGRAMX_STATE_TOKEN</comment> env, <comment>~/.config/ngramx/config.json</comment>
(<comment>stateToken</comment>), or an <comment>op://</comment> reference.

Review-mode checkouts (`.ngramx/worktree-mode = review`) block <comment>work.started</comment>
and <comment>agent.*</comment> unless you pass <comment>--claim</comment> (agent.started only) or <comment>--force</comment>.

Always exits 0 — failures are logged and offline events are spooled to
<comment>~/.cache/ngramx/linear-events.jsonl</comment>.
HELP)
            ->addArgument('event', InputArgument::REQUIRED, 'Event type (e.g. work.started, agent.started)')
            ->addArgument('ticket', InputArgument::REQUIRED, 'Linear issue key or slug (GIG-5132 / gig-5132)')
            ->addOption('cwd', null, InputOption::VALUE_REQUIRED, 'Checkout path for worktree-mode lookup (default: cwd)')
            ->addOption('claim', null, InputOption::VALUE_NONE, 'Allow agent.started from a review-mode checkout')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Bypass worktree-mode gating')
            ->addOption('event-id', null, InputOption::VALUE_REQUIRED, 'Stable event id (defaults to a generated id)')
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'payload.source (default: ngramx)')
            ->addOption('run-id', null, InputOption::VALUE_REQUIRED, 'payload.runId for agent leases')
            ->addOption('json', null, InputOption::VALUE_REQUIRED, 'Extra JSON object merged into payload');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);
        $emitter = $this->emitter ?? EventEmitter::createDefault();

        $eventType = (string) $input->getArgument('event');
        $ticket = (string) $input->getArgument('ticket');
        $issueKey = WorktreeMode::issueKeyFromSlug($ticket) ?? strtoupper(trim($ticket));

        $cwdOption = $input->getOption('cwd');
        $cwd = is_string($cwdOption) && trim($cwdOption) !== ''
            ? trim($cwdOption)
            : (getcwd() ?: '.');
        $mode = WorktreeMode::readWalkingUp($cwd);

        $payload = [
            'source' => $this->stringOption($input, 'source') ?? 'ngramx',
        ];
        $runId = $this->stringOption($input, 'run-id');
        if ($runId !== null) {
            $payload['runId'] = $runId;
            $payload['ttlSeconds'] = 900;
        }

        $jsonOption = $this->stringOption($input, 'json');
        if ($jsonOption !== null) {
            try {
                $extra = json_decode($jsonOption, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($extra)) {
                    $payload = array_merge($payload, $extra);
                }
            } catch (\Throwable $e) {
                $formatter->warning('Invalid --json payload: ' . $e->getMessage());
            }
        }

        $result = $emitter->emit($eventType, $issueKey, $payload, [
            'mode' => $mode,
            'claim' => (bool) $input->getOption('claim'),
            'force' => (bool) $input->getOption('force'),
            'eventId' => $this->stringOption($input, 'event-id'),
        ]);

        match ($result->status) {
            'ok' => $formatter->success('✓ ' . $result->message . ($result->duplicate ? ' (duplicate)' : '')),
            'spooled' => $formatter->warning($result->message),
            'skipped', 'blocked' => $formatter->info($result->message),
            default => $formatter->warning($result->message),
        };

        return Command::SUCCESS;
    }

    private function stringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
