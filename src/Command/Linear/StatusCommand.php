<?php

declare(strict_types=1);

namespace Ngramx\Command\Linear;

use Ngramx\LinearState\EventEmitter;
use Ngramx\LinearState\StateClient;
use Ngramx\LinearState\StateConfig;
use Ngramx\LinearState\WorktreeMode;
use Ngramx\Output\OutputFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `ngramx linear status <ticket>` — read current facts / history from the state machine.
 */
class StatusCommand extends Command
{
    public function __construct(
        private readonly ?StateClient $client = null,
        private readonly ?StateConfig $config = null,
        private readonly ?EventEmitter $emitter = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('linear:status')
            ->setDescription('Show Linear state-machine facts and recent history for a ticket')
            ->addArgument('ticket', InputArgument::REQUIRED, 'Linear issue key or slug (GIG-5132 / gig-5132)')
            ->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'History row limit (1–200)', '20')
            ->addOption('json', null, InputOption::VALUE_NONE, 'Print raw JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);
        $config = $this->config ?? StateConfig::fromEnvironment();
        $client = $this->client ?? new StateClient($config);
        $emitter = $this->emitter ?? EventEmitter::createDefault();

        // Opportunistically flush any spooled emits before reading.
        $emitter->flushSpool();

        $token = $config->token();
        if ($token === null || $token === '') {
            $formatter->info('NGRAMX_STATE_TOKEN unset; cannot query the state machine.');

            return Command::SUCCESS;
        }

        $ticket = (string) $input->getArgument('ticket');
        $issueKey = WorktreeMode::issueKeyFromSlug($ticket) ?? strtoupper(trim($ticket));
        $limit = max(1, min(200, (int) $input->getOption('limit')));

        $result = $client->getHistory($issueKey, $limit);
        if (!$result['ok'] || !is_array($result['body'])) {
            $formatter->warning('Failed to fetch status: ' . ($result['error'] ?? 'unknown error'));

            return Command::SUCCESS;
        }

        $body = $result['body'];

        if ((bool) $input->getOption('json')) {
            $output->writeln((string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return Command::SUCCESS;
        }

        $formatter->section("Linear state: {$issueKey}");
        $status = $body['currentStatus'] ?? null;
        $formatter->info('Current status: ' . (is_string($status) && $status !== '' ? $status : '(unknown)'));

        $facts = $body['facts'] ?? null;
        if (is_array($facts)) {
            $workAnnounced = ($facts['workAnnounced'] ?? false) ? 'yes' : 'no';
            $leases = is_array($facts['leases'] ?? null) ? count($facts['leases']) : 0;
            $prs = is_array($facts['linkedPrs'] ?? null) ? count($facts['linkedPrs']) : 0;
            $formatter->info("Facts: workAnnounced={$workAnnounced}, leases={$leases}, linkedPrs={$prs}");
        }

        $history = $body['history'] ?? [];
        if (is_array($history) && $history !== []) {
            $output->writeln('');
            $formatter->info('Recent transitions:');
            foreach (array_slice($history, 0, $limit) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $decision = (string) ($row['decision'] ?? '');
                $type = (string) ($row['eventType'] ?? '');
                $from = (string) ($row['fromStatus'] ?? '-');
                $to = (string) ($row['toStatus'] ?? '-');
                $output->writeln("  - {$type}: {$from} → {$to} ({$decision})");
            }
        }

        return Command::SUCCESS;
    }
}
