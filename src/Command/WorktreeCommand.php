<?php

declare(strict_types=1);

namespace Ngramx\Command;

use Exception;
use Ngramx\Config\Exception\ConfigException;
use Ngramx\Config\Schema\NgramxConfig;
use Ngramx\LinearState\WorktreeMode;
use Ngramx\Output\EnvironmentOverviewRenderer;
use Ngramx\Output\OutputFormatter;
use Ngramx\Worktree\WorktreeAdopter;
use Ngramx\Worktree\WorktreeIdentity;
use Ngramx\Worktree\WorktreePaths;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;

/**
 * `ngramx worktree <ticket>` — start (or continue) your own work on a ticket in
 * an isolated git worktree with its own parallel dev environment.
 *
 * This is the "author" counterpart to `ngramx review`: `review` checks out
 * someone else's branch, while `worktree` finds your branch for the ticket (or
 * creates a fresh `{team}-{number}` branch when none exists yet) and brings up
 * an environment for it. All of the heavy lifting — worktree creation,
 * dependency priming, environment startup — is shared with ReviewCommand.
 */
class WorktreeCommand extends ReviewCommand
{
    protected function configure(): void
    {
        $this
            ->setName('worktree')
            ->setDescription('Create (or reuse) a git worktree with an isolated dev environment for working on a ticket')
            ->addArgument('ticket', InputArgument::OPTIONAL, 'The ticket to work on: a bare number ("2345", prefixed with the configured default team), or a full reference ("gig-2345" / "gig2345"). Omit on a feature branch to move the current branch into a worktree. With --cleanup, a bare number is treated as the 1-based index from `ngramx status` (use a ticket reference like "gig-2345" to target by ticket instead).')
            ->addOption('quick', null, InputOption::VALUE_NONE, 'Use the "clear" command instead of "fresh" — skips the database reset. Only safe on branches with no schema or seed changes.')
            ->addOption('cursor', 'c', InputOption::VALUE_NONE, 'Open the worktree in an editor once it is ready. Uses hooks.onReview when that is set, otherwise Cursor.')
            ->addOption('editor', null, InputOption::VALUE_REQUIRED, 'Run this command when the worktree is ready (e.g. zed, code, cursor, or any shell command). Overrides hooks.onReview. {path} and $NGRAMX_PATH are the worktree path.')
            ->addOption('all', null, InputOption::VALUE_NONE, 'With --cleanup: target every worktree, without asking.')
            ->addOption('cleanup', null, InputOption::VALUE_NONE, 'Stop and remove worktree(s) + parallel environments. The argument can be a list index, a ticket, a namespace, or any fragment of a worktree or branch name; ambiguous matches ask which one. With no argument you pick from a list (including "all").')
            ->addOption('list', 'l', InputOption::VALUE_NONE, 'Show the project overview: the main checkout and every worktree, with branch, running state and URL. Same as `ngramx status`.')
            ->addOption('no-host-mapping', null, InputOption::VALUE_NONE, 'Do not expose container ports to the host. Use on shared or headless machines where host ports may already be taken; reach the app over the Docker network instead.')
            ->addOption('anon', null, InputOption::VALUE_NONE, 'Connect to the shared anonymized hosted DB (postmaclone.shared) when bringing the worktree up; cleanup runs postmaclone disconnect automatically')
            ->addOption('branch', 'b', InputOption::VALUE_REQUIRED, 'Use this exact branch instead of searching for one matching the ticket. Created from origin/<integration> if it does not exist yet.');
    }

    protected function worktreeMode(): string
    {
        return WorktreeMode::AUTHOR;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);
        $ticketArgument = $input->getArgument('ticket');
        $rawTicket = is_string($ticketArgument) ? trim($ticketArgument) : '';

        try {
            $configPath = $this->configLoader->findConfigFile();
            $config = $this->configLoader->load($configPath);
            $repositoryPath = dirname($configPath);

            if ((bool) $input->getOption('list')) {
                return $this->runWorktreeStatus($output, $formatter, $config, $repositoryPath);
            }

            if ((bool) $input->getOption('cleanup')) {
                // Accepts a list index, a ticket, a namespace or any fragment of
                // a folder/branch name; with nothing at all it offers the list
                // to choose from rather than removing every environment.
                $targets = $this->resolveCleanupTargets(
                    $input,
                    $output,
                    $formatter,
                    $repositoryPath,
                    $config,
                    $rawTicket,
                );

                if ($targets === null) {
                    return Command::FAILURE;
                }

                return $this->runCleanupFor($output, $formatter, $repositoryPath, $targets);
            }

            if ($rawTicket === '') {
                return $this->runWorktreeFromCurrentBranch(
                    $input,
                    $output,
                    $formatter,
                    $config,
                    $repositoryPath
                );
            }

            $ticketSlug = WorktreeIdentity::normalizeTicket($rawTicket, $config->defaultTeam);

            $formatter->section("Preparing worktree for ticket: $ticketSlug");

            $formatter->info('Fetching latest changes from origin...');
            if (!$this->gitRepositoryService->fetchFromOrigin($repositoryPath)) {
                $formatter->error('Failed to fetch from origin. Make sure you have git configured on your host machine and have access to the repository.');
                return Command::FAILURE;
            }

            // An explicit --branch wins outright: no search, no "most recent"
            // heuristic. Automation that already knows which branch it wants
            // otherwise has no way to say so.
            $pinnedBranch = $input->getOption('branch');
            $pinnedBranch = is_string($pinnedBranch) ? trim($pinnedBranch) : '';

            // The argument may itself be the exact name of an existing branch
            // ("feat/retire-nova-flux"). Slugging it as a ticket would turn the
            // slash into a dash, miss the branch and start a fresh one from the
            // integration branch, so treat it as `--branch=<name>`.
            if ($pinnedBranch === '' && $this->isExistingBranchName($repositoryPath, $rawTicket)) {
                $pinnedBranch = $rawTicket;
            }

            if ($pinnedBranch !== '') {
                $branchIsKnown = $this->gitRepositoryService->localBranchExists($repositoryPath, $pinnedBranch)
                    || $this->gitRepositoryService->remoteTrackingBranchExists($repositoryPath, $pinnedBranch)
                    || $this->gitRepositoryService->findBranchesContaining($repositoryPath, $pinnedBranch) !== [];

                $formatter->info($branchIsKnown
                    ? "Using the requested branch '$pinnedBranch'."
                    : "Requested branch '$pinnedBranch' does not exist yet — it will be created.");

                if (!$this->maybeAdoptClaudeWorktreeForBranch(
                    $repositoryPath,
                    $pinnedBranch,
                    $ticketSlug,
                    $input,
                    $output,
                    $formatter
                )) {
                    return Command::SUCCESS;
                }

                return $this->runWorktreeReview(
                    $input,
                    $output,
                    $formatter,
                    $config,
                    $repositoryPath,
                    $pinnedBranch,
                    $ticketSlug,
                    createNewBranch: !$branchIsKnown
                );
            }

            $formatter->info('Searching branches for the ticket...');
            $branchNames = $this->findTicketBranches($repositoryPath, $rawTicket, $ticketSlug);

            if ($branchNames === []) {
                // A previous `ngramx worktree` run may have created the branch
                // locally without it ever being pushed; reuse it rather than
                // failing to re-create a branch that already exists.
                $createNewBranch = !$this->gitRepositoryService->localBranchExists($repositoryPath, $ticketSlug);

                $formatter->info($createNewBranch
                    ? "No existing branches found — a new branch '$ticketSlug' will be created."
                    : "No remote branches found — reusing the local branch '$ticketSlug'.");

                if (!$this->maybeAdoptClaudeWorktreeForBranch(
                    $repositoryPath,
                    $ticketSlug,
                    $ticketSlug,
                    $input,
                    $output,
                    $formatter
                )) {
                    return Command::SUCCESS;
                }

                return $this->runWorktreeReview(
                    $input,
                    $output,
                    $formatter,
                    $config,
                    $repositoryPath,
                    $ticketSlug,
                    $ticketSlug,
                    createNewBranch: $createNewBranch
                );
            }

            // Check if any matching branches are in Claude worktrees before attempting selection.
            // This allows offering adoption rather than failing with "already checked out".
            foreach ($branchNames as $branch) {
                $worktreePath = $this->gitRepositoryService->findWorktreePathForBranch($repositoryPath, $branch);
                if ($worktreePath !== null && WorktreePaths::isClaudeDefault($worktreePath)) {
                    if (!$this->maybeAdoptClaudeWorktreeForBranch(
                        $repositoryPath,
                        $branch,
                        $ticketSlug,
                        $input,
                        $output,
                        $formatter
                    )) {
                        return Command::SUCCESS;
                    }

                    // After adoption, continue with the normal flow to bring up the environment.
                    return $this->runWorktreeReview(
                        $input,
                        $output,
                        $formatter,
                        $config,
                        $repositoryPath,
                        $branch,
                        $ticketSlug
                    );
                }
            }

            try {
                /** @var list<string> $matchingBranches */
                $matchingBranches = array_values($branchNames);

                $selectedBranch = $this->gitRepositoryService->selectBranchForWorktree(
                    $repositoryPath,
                    $matchingBranches,
                    $input,
                    $output,
                    fn (string $message) => $formatter->info($message),
                    fn (string $message) => $formatter->warning($message),
                    fn (string $branch) => str_starts_with($branch, $ticketSlug),
                    // A branch sitting in this ticket's own worktree is reusable,
                    // not a conflict — otherwise a half-finished run is unrepeatable.
                    $this->worktreePathFor($repositoryPath, $ticketSlug)
                );
            } catch (RuntimeException $e) {
                $formatter->error($e->getMessage());

                return Command::FAILURE;
            }

            return $this->runWorktreeReview(
                $input,
                $output,
                $formatter,
                $config,
                $repositoryPath,
                $selectedBranch,
                $ticketSlug
            );
        } catch (ConfigException $e) {
            $formatter->error("Configuration error: {$e->getMessage()}");
            return Command::FAILURE;
        } catch (Exception $e) {
            $formatter->error("Error: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    /**
     * Whether $name is exactly an existing local branch or an origin branch
     * (not merely a substring of one, unlike the ticket search). Plain ticket
     * references are excluded.
     */
    private function isExistingBranchName(string $repositoryPath, string $name): bool
    {
        // "4964", "gig-4964" and "gig4964" are ticket references, never branch
        // names: they keep going through the ticket search, which also finds
        // descriptively suffixed siblings.
        if (preg_match('/^(?:[a-z]+-?)?\d+$/i', $name) === 1) {
            return false;
        }

        return $this->gitRepositoryService->localBranchExists($repositoryPath, $name)
            || $this->gitRepositoryService->remoteTrackingBranchExists($repositoryPath, $name);
    }

    /**
     * Search remote and local branches for the ticket, trying the most specific
     * spelling first: the canonical slug ("gig-2345"), then the hyphen-less variant
     * ("gig2345"), then the bare number ("2345"), then the raw user input when it
     * looks like a full branch name. The first spelling that matches anything
     * wins, so a branch named with either convention is found without the
     * bare-number fallback dragging in unrelated tickets.
     *
     * @return array<string> Branch names (without origin/ prefix)
     */
    private function findTicketBranches(string $repositoryPath, string $rawTicket, string $ticketSlug): array
    {
        $prefixMatches = $this->gitRepositoryService->findBranchesForTicketPrefix($repositoryPath, $ticketSlug);
        if ($prefixMatches !== []) {
            return $prefixMatches;
        }

        $normalisedRaw = strtolower(trim($rawTicket));
        if ($normalisedRaw !== $ticketSlug && $this->gitRepositoryService->localBranchExists($repositoryPath, $normalisedRaw)) {
            return [$normalisedRaw];
        }

        $candidates = [str_replace('-', '', $ticketSlug)];

        if (preg_match('/^\d+$/', $rawTicket) === 1) {
            $candidates[] = $rawTicket;
        }

        foreach (array_unique($candidates) as $candidate) {
            $branches = $this->gitRepositoryService->findBranchesContaining($repositoryPath, $candidate);
            if ($branches !== []) {
                return $branches;
            }
        }

        foreach (array_unique($candidates) as $candidate) {
            $branches = $this->gitRepositoryService->findLocalBranchesContaining($repositoryPath, $candidate);
            if ($branches !== []) {
                return $branches;
            }
        }

        return [];
    }

    /**
     * Move the currently checked-out feature branch into a worktree, freeing the
     * main checkout to return to the integration branch.
     */
    private function runWorktreeFromCurrentBranch(
        InputInterface $input,
        OutputInterface $output,
        OutputFormatter $formatter,
        NgramxConfig $config,
        string $repositoryPath
    ): int {
        $currentBranch = $this->gitRepositoryService->getCurrentBranch($repositoryPath);
        if ($currentBranch === null) {
            $formatter->error('Could not determine the current branch. Check out a feature branch and try again.');
            return Command::FAILURE;
        }

        if ($this->gitRepositoryService->isIntegrationBranch($currentBranch)) {
            return $this->runWorktreePicker($input, $output, $formatter, $config, $repositoryPath);
        }

        $featureBranch = $currentBranch;
        $ticketSlug = WorktreeIdentity::deriveTicketSlug($featureBranch, $featureBranch);

        $formatter->section("Preparing worktree for current branch: $featureBranch");

        $didStash = false;
        if ($this->gitRepositoryService->hasUncommittedChanges($repositoryPath)) {
            $formatter->info('Stashing uncommitted changes...');
            if (!$this->gitRepositoryService->stashPush($repositoryPath, "ngramx worktree: {$featureBranch}")) {
                $formatter->error('Failed to stash uncommitted changes.');
                return Command::FAILURE;
            }
            $didStash = true;
        }

        $integrationBranch = $this->gitRepositoryService->resolveDefaultIntegrationBranch($repositoryPath);
        $formatter->info("Switching main checkout to {$integrationBranch}...");
        if (!$this->gitRepositoryService->checkoutLocalBranch($repositoryPath, $integrationBranch)) {
            $message = "Failed to switch the main checkout to '{$integrationBranch}'.";
            $details = trim($this->gitRepositoryService->lastCheckoutError());
            if ($details !== '') {
                $message .= "\n\n" . OutputFormatter::escape($details);
            }
            $formatter->error($message);

            if ($didStash) {
                $formatter->info('Restoring stashed changes in the main checkout...');
                $this->gitRepositoryService->stashPop($repositoryPath);
            }

            return Command::FAILURE;
        }

        return $this->runWorktreeReview(
            $input,
            $output,
            $formatter,
            $config,
            $repositoryPath,
            $featureBranch,
            $ticketSlug,
            popStash: $didStash
        );
    }

    /**
     * Render the same repository overview as `ngramx status`: the main
     * checkout plus every worktree with its branch, running state and URL.
     * The indices are what `--cleanup <n>` uses.
     */
    private function runWorktreeStatus(
        OutputInterface $output,
        OutputFormatter $formatter,
        NgramxConfig $config,
        string $repositoryPath
    ): int {
        $snapshot = $this->inventory->collect($repositoryPath, $config, $repositoryPath);

        (new EnvironmentOverviewRenderer($output, $formatter))
            ->render($snapshot['root'], $snapshot['worktrees']);

        return Command::SUCCESS;
    }

    /**
     * When a branch is checked out under `.claude/worktrees/`, offer adoption
     * into `.ngramx/worktrees/` instead of failing with "already checked out".
     *
     * @return bool False when the user cancels; true when adoption is unnecessary or completed.
     */
    private function maybeAdoptClaudeWorktreeForBranch(
        string $repositoryPath,
        string $branch,
        string $ticketSlug,
        InputInterface $input,
        OutputInterface $output,
        OutputFormatter $formatter,
    ): bool {
        $existingPath = $this->gitRepositoryService->findWorktreePathForBranch($repositoryPath, $branch);
        if ($existingPath === null || !WorktreePaths::isClaudeDefault($existingPath)) {
            return true;
        }

        $formatter->warning("Branch '{$branch}' is already checked out in a Claude Code worktree:");
        $formatter->info($existingPath);

        $question = new ChoiceQuestion(
            'What would you like to do?',
            ['Adopt into ngramx (move to .ngramx/worktrees/)', 'Cancel'],
            0
        );
        $helper = new QuestionHelper();
        $choice = $helper->ask($input, $output, $question);

        if ($choice !== 'Adopt into ngramx (move to .ngramx/worktrees/)') {
            $formatter->info('Cancelled.');

            return false;
        }

        $preferredFolder = WorktreeIdentity::folderName(
            $ticketSlug,
            WorktreeIdentity::sanitizeSegment(basename($repositoryPath))
        );
        $adopter = new WorktreeAdopter($this->gitRepositoryService);

        try {
            $targetPath = $adopter->adopt($repositoryPath, $existingPath, $branch, $preferredFolder);
        } catch (RuntimeException $e) {
            $formatter->error($e->getMessage());

            return false;
        }

        $formatter->success("Adopted Claude worktree into: {$targetPath}");

        return true;
    }

    /**
     * Interactive picker when no ticket argument was given on an integration branch.
     * Only shows currently checked-out worktrees to avoid overwhelming the user with
     * hundreds of historical ticket folders.
     */
    private function runWorktreePicker(
        InputInterface $input,
        OutputInterface $output,
        OutputFormatter $formatter,
        NgramxConfig $config,
        string $repositoryPath
    ): int {
        $branchMap = $this->gitRepositoryService->listWorktreeBranches($repositoryPath);

        /** @var list<string> $labels */
        $labels = [];
        /** @var list<array{type: string, branch?: string, path?: string}> $options */
        $options = [];

        foreach ($this->inventory->listWorktreeDirectories($repositoryPath) as $path) {
            $branch = $branchMap[$path] ?? basename($path);
            $labels[] = "Managed worktree: {$branch} ({$path})";
            $options[] = ['type' => 'managed', 'branch' => $branch, 'path' => $path];
        }

        foreach ($this->inventory->listClaudeWorktreeDirectories($repositoryPath) as $path) {
            $branch = $branchMap[$path] ?? basename($path);
            $labels[] = "Claude worktree (adopt): {$branch} ({$path})";
            $options[] = ['type' => 'claude', 'branch' => $branch, 'path' => $path];
        }

        if ($labels === []) {
            $formatter->warning(
                'No active worktrees found. '
                . 'Specify a ticket (for example `ngramx worktree gig-1234`) or switch to a feature branch.'
            );

            return Command::SUCCESS;
        }

        $labels[] = 'Cancel';
        $options[] = ['type' => 'cancel'];

        $question = new ChoiceQuestion('Select a worktree to continue:', $labels, count($labels) - 1);
        $helper = new QuestionHelper();
        $selectedLabel = $helper->ask($input, $output, $question);
        $index = array_search($selectedLabel, $labels, true);
        if ($index === false) {
            return Command::FAILURE;
        }

        $selected = $options[$index];
        if ($selected['type'] === 'cancel') {
            $formatter->info('Cancelled.');

            return Command::SUCCESS;
        }

        $branch = $selected['branch'] ?? '';
        if ($branch === '' || $branch === '(detached)') {
            $formatter->error('Could not determine the branch for the selected worktree.');

            return Command::FAILURE;
        }

        $ticketSlug = WorktreeIdentity::deriveTicketSlug($branch, $branch);

        if ($selected['type'] === 'claude' && isset($selected['path'])) {
            if (!$this->maybeAdoptClaudeWorktreeForBranch(
                $repositoryPath,
                $branch,
                $ticketSlug,
                $input,
                $output,
                $formatter
            )) {
                return Command::SUCCESS;
            }
        }

        $formatter->info('Fetching latest changes from origin...');
        if (!$this->gitRepositoryService->fetchFromOrigin($repositoryPath)) {
            $formatter->error('Failed to fetch from origin.');

            return Command::FAILURE;
        }

        return $this->runWorktreeReview(
            $input,
            $output,
            $formatter,
            $config,
            $repositoryPath,
            $branch,
            $ticketSlug
        );
    }
}
