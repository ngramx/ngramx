<?php

declare(strict_types=1);

namespace Ngramx\Command;

use Ngramx\Agents\AgentsMdSynchronizer;
use Ngramx\Agents\AgentsSyncOrchestrator;
use Ngramx\Config\ConfigLoader;
use Ngramx\Config\Exception\ConfigException;
use Ngramx\Config\Validator\ConfigValidator;
use Ngramx\Output\OutputFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SyncAgentsCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('sync-agents')
            ->setDescription('Update Ngramx-managed agent instructions for all configured targets')
            ->addOption('no-hooks', null, InputOption::VALUE_NONE, 'Skip Claude/Cursor/git Linear hook installation');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);

        try {
            $configLoader = new ConfigLoader(new ConfigValidator());
            $configPath = $configLoader->findConfigFile();
            $projectRoot = dirname($configPath);
            $config = $configLoader->load($configPath);
        } catch (ConfigException) {
            $formatter->error('No ngramx.yml found in this directory or parent directories.');

            return Command::FAILURE;
        }

        $sync = new AgentsMdSynchronizer();
        if ($sync->hasMalformedManagedMarkers($projectRoot)) {
            $formatter->warning(
                'AGENTS.md contains malformed NGRAMX_AGENTS_MANAGED markers (e.g. END before BEGIN, '
                . 'or a BEGIN with no matching END). Ngramx will not modify the file until the '
                . 'markers are fixed or the managed block is removed.'
            );

            return Command::FAILURE;
        }

        $installHooks = !(bool) $input->getOption('no-hooks');
        $orchestrator = new AgentsSyncOrchestrator();
        $result = $orchestrator->sync($projectRoot, $config->agents, $installHooks);

        if (in_array('agents_md', $config->agents->targets, true)) {
            $formatter->warning(
                'agents.targets includes agents_md, which is no longer written. '
                . 'AGENTS.md stays project-owned. Remove agents_md from ngramx.yml.'
            );
        }

        $targetsChanged = $result['targets_changed'];
        $skillsChanged = $result['skills_changed'];
        $gitignoreChanged = $result['gitignore_changed'];
        $agentHooksChanged = $result['agent_hooks_changed'];
        $gitHooksChanged = $result['git_hooks_changed'];

        $writtenTargets = array_values(array_filter(
            $targetsChanged,
            static fn (string $target): bool => $target !== 'agents_md_retired',
        ));

        $anythingChanged = $writtenTargets !== []
            || $skillsChanged
            || $gitignoreChanged
            || $agentHooksChanged
            || $gitHooksChanged
            || in_array('agents_md_retired', $targetsChanged, true);

        if (!$anythingChanged) {
            $formatter->info('All agent targets are already up to date.');

            return Command::SUCCESS;
        }

        if (in_array('agents_md_retired', $targetsChanged, true)) {
            $formatter->success('✓ Removed the Ngramx-managed section from AGENTS.md');
        }

        foreach ($writtenTargets as $target) {
            $formatter->success("✓ Updated: $target");
        }

        if ($skillsChanged) {
            $formatter->success('✓ Skills synchronized to: ' . implode(', ', $config->agents->skills));
        }

        if ($gitignoreChanged) {
            $formatter->success('✓ Updated .gitignore for generated agent files');
        }

        if ($agentHooksChanged) {
            $formatter->success('✓ Installed Claude/Cursor Linear state hooks');
        }

        if ($gitHooksChanged) {
            $formatter->success('✓ Installed git post-commit/pre-push Linear hooks');
        }

        return Command::SUCCESS;
    }
}
