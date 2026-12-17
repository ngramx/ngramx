<?php

declare(strict_types=1);

namespace Ngramx\Command\Linear;

use Ngramx\LinearState\HookHandler;
use Ngramx\Output\OutputFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `ngramx linear hook <event>` — Claude/Cursor/git hook entrypoint.
 *
 * Always soft-fails (exit 0) so agent UX never blocks on network or mode gates.
 */
class HookCommand extends Command
{
    public function __construct(
        private readonly ?HookHandler $handler = null,
        private readonly ?string $stdinOverride = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('linear:hook')
            ->setDescription('Handle a Claude/Cursor/git hook event for the Linear state machine')
            ->setHelp(<<<'HELP'
Invoked by installed Claude Code, Cursor, or git hooks. Reads optional JSON from
stdin (cwd, session_id, tool_name, …) and emits facts via the GIG-5132 client.

  <info>ngramx linear hook session-start</info>
  <info>ngramx linear hook prompt</info>
  <info>ngramx linear hook tool --modified</info>
  <info>ngramx linear hook stop</info>
  <info>ngramx linear hook work-started</info>
  <info>ngramx linear hook flush-stop --session … --delay 75</info>

Review-mode checkouts (`.ngramx/worktree-mode = review`) stay silent except an
explicit re-prompt (<comment>prompt</comment> → <comment>agent.started</comment> with claim).

Disable with <comment>NGRAMX_LINEAR_HOOKS=0</comment>. Always exits 0.
HELP)
            ->addArgument('event', InputArgument::REQUIRED, 'Hook event (session-start, prompt, tool, stop, …)')
            ->addOption('cwd', null, InputOption::VALUE_REQUIRED, 'Checkout path (default: stdin cwd or process cwd)')
            ->addOption('session', null, InputOption::VALUE_REQUIRED, 'Stable session key (default: stdin session_id)')
            ->addOption('claim', null, InputOption::VALUE_NONE, 'Force claim semantics (agent.started from review)')
            ->addOption('modified', null, InputOption::VALUE_NONE, 'Mark this tool event as file-modifying')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Bypass worktree-mode gating')
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'payload.source override')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds to wait before flush-stop (default 75)')
            ->addOption('quiet', 'q', InputOption::VALUE_NONE, 'Suppress human-readable output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);
        $handler = $this->handler ?? HookHandler::createDefault();
        $quiet = (bool) $input->getOption('quiet');

        $stdin = $this->stdinOverride ?? $this->readStdin();
        $payload = $this->decodePayload($stdin);

        $options = [
            'cwd' => $this->stringOption($input, 'cwd'),
            'session' => $this->stringOption($input, 'session'),
            'claim' => (bool) $input->getOption('claim'),
            'modified' => (bool) $input->getOption('modified'),
            'force' => (bool) $input->getOption('force'),
            'source' => $this->stringOption($input, 'source') ?? 'ngramx-hook',
        ];

        $delay = $this->stringOption($input, 'delay');
        if ($delay !== null && is_numeric($delay)) {
            $options['delay'] = (int) $delay;
        }

        // Drop null cwd/session so handler falls back to payload/cwd.
        $options = array_filter(
            $options,
            static fn (mixed $value): bool => $value !== null,
        );

        try {
            $result = $handler->handle((string) $input->getArgument('event'), $payload, $options);
        } catch (\Throwable $e) {
            if (!$quiet) {
                $formatter->warning('Hook soft-failed: ' . $e->getMessage());
            }

            return Command::SUCCESS;
        }

        if (!$quiet) {
            match ($result->status) {
                'ok' => $formatter->success('✓ ' . $result->message),
                'spooled' => $formatter->warning($result->message),
                'skipped', 'blocked' => $formatter->info($result->message),
                default => $formatter->warning($result->message),
            };
        }

        return Command::SUCCESS;
    }

    private function readStdin(): string
    {
        if (stream_isatty(STDIN)) {
            return '';
        }

        $raw = stream_get_contents(STDIN);

        return is_string($raw) ? $raw : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(string $stdin): array
    {
        $stdin = trim($stdin);
        if ($stdin === '') {
            return [];
        }

        try {
            $decoded = json_decode($stdin, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function stringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
