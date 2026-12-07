<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Command;

use Ngramx\Command\WorktreeCommand;
use Ngramx\Config\ConfigLoader;
use Ngramx\Config\LockFile;
use Ngramx\Config\Schema\CommandDefinition;
use Ngramx\Config\Schema\DockerConfig;
use Ngramx\Config\Schema\N8nConfig;
use Ngramx\Config\Schema\NgramxConfig;
use Ngramx\Config\Schema\SetupConfig;
use Ngramx\Docker\DockerCompose;
use Ngramx\Git\GitRepositoryService;
use Ngramx\Laravel\LaravelService;
use Ngramx\Orchestrator\CommandOrchestrator;
use Ngramx\Worktree\OwnershipReconcileResult;
use Ngramx\Worktree\WorktreeDependencyPrimer;
use Ngramx\Worktree\WorktreeIdentity;
use Ngramx\Worktree\WorktreeOwnershipReconciler;
use Ngramx\Worktree\WorktreeUrlResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class WorktreeCommandTest extends TestCase
{
    private ConfigLoader $configLoader;
    private DockerCompose $dockerCompose;
    private LockFile $lockFile;
    private GitRepositoryService $gitRepositoryService;
    private LaravelService $laravelService;
    private CommandOrchestrator $commandOrchestrator;
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->configLoader = $this->createMock(ConfigLoader::class);
        $this->dockerCompose = $this->createMock(DockerCompose::class);
        $this->lockFile = $this->createMock(LockFile::class);
        $this->gitRepositoryService = $this->createMock(GitRepositoryService::class);
        $this->laravelService = $this->createMock(LaravelService::class);
        $this->commandOrchestrator = $this->createMock(CommandOrchestrator::class);

        $this->tmpDir = sys_get_temp_dir() . '/ngramx-worktree-cmd-test-' . uniqid();
        mkdir($this->tmpDir, 0755, true);

        // A worktree environment that is "already running" skips the in-process
        // `up`, which a bare CommandTester cannot execute anyway.
        $this->dockerCompose->expects($this->any())->method('isServiceRunning')->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('fetchFromOrigin')->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('prepareIntegrationBranchForNewWorktree')->willReturn(true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tmpDir);
    }

    public function test_command_is_configured_correctly(): void
    {
        $command = $this->createCommand();
        $definition = $command->getDefinition();

        $this->assertSame('worktree', $command->getName());
        $this->assertNotEmpty($command->getDescription());
        $this->assertTrue($definition->hasArgument('ticket'));
        $this->assertFalse($definition->getArgument('ticket')->isRequired());
        $this->assertTrue($definition->hasOption('quick'));
        $this->assertTrue($definition->hasOption('cursor'));
        $this->assertSame('c', $definition->getOption('cursor')->getShortcut());
        $this->assertTrue($definition->hasOption('editor'));
        $this->assertFalse($definition->hasOption('worktree'));
        $this->assertTrue($definition->hasOption('cleanup'));
        $this->assertTrue($definition->hasOption('list'));
        $this->assertSame('l', $definition->getOption('list')->getShortcut());
        $this->assertTrue($definition->hasOption('no-host-mapping'));
        $this->assertFalse($definition->getOption('no-host-mapping')->acceptValue());
        $this->assertTrue($definition->hasOption('anon'));
        $this->assertTrue($definition->hasOption('branch'));
        $this->assertTrue($definition->getOption('branch')->isValueRequired());
        $this->assertSame('b', $definition->getOption('branch')->getShortcut());
    }

    public function test_it_offers_a_picker_when_no_ticket_on_integration_branch(): void
    {
        $this->setupConfigLoader($this->createMockConfig());

        $this->gitRepositoryService->expects($this->once())
            ->method('getCurrentBranch')
            ->with($this->tmpDir)
            ->willReturn('main');
        $this->gitRepositoryService->expects($this->once())
            ->method('isIntegrationBranch')
            ->with('main')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->any())
            ->method('listWorktreeBranches')
            ->willReturn([]);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute([]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('No active worktrees found', $tester->getDisplay());
        $this->assertStringContainsString('Specify a ticket', $tester->getDisplay());
    }

    public function test_it_moves_the_current_feature_branch_into_a_worktree(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->gitRepositoryService->expects($this->once())
            ->method('getCurrentBranch')
            ->with($this->tmpDir)
            ->willReturn('gig-123-fix-thing');
        $this->gitRepositoryService->expects($this->once())
            ->method('isIntegrationBranch')
            ->with('gig-123-fix-thing')
            ->willReturn(false);
        $this->gitRepositoryService->expects($this->once())
            ->method('hasUncommittedChanges')
            ->with($this->tmpDir)
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->once())
            ->method('stashPush')
            ->with($this->tmpDir, 'ngramx worktree: gig-123-fix-thing')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->once())
            ->method('resolveDefaultIntegrationBranch')
            ->with($this->tmpDir)
            ->willReturn('main');
        $this->gitRepositoryService->expects($this->once())
            ->method('checkoutLocalBranch')
            ->with($this->tmpDir, 'main')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->tmpDir, $this->anything(), 'gig-123-fix-thing')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->once())
            ->method('stashPop')
            ->willReturn(true);

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute([]);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString('Preparing worktree for current branch: gig-123-fix-thing', $tester->getDisplay());
        $this->assertStringContainsString('Stashing uncommitted changes', $tester->getDisplay());
        $this->assertStringContainsString('Switching main checkout to main', $tester->getDisplay());
        $this->assertStringContainsString('Restoring stashed changes into the worktree', $tester->getDisplay());
    }

    public function test_it_skips_stash_when_worktree_from_current_branch_is_clean(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-456');

        $this->gitRepositoryService->expects($this->once())
            ->method('getCurrentBranch')
            ->willReturn('gig-456-feature');
        $this->gitRepositoryService->expects($this->once())
            ->method('isIntegrationBranch')
            ->willReturn(false);
        $this->gitRepositoryService->expects($this->once())
            ->method('hasUncommittedChanges')
            ->willReturn(false);
        $this->gitRepositoryService->expects($this->never())->method('stashPush');
        $this->gitRepositoryService->expects($this->once())
            ->method('resolveDefaultIntegrationBranch')
            ->willReturn('main');
        $this->gitRepositoryService->expects($this->once())
            ->method('checkoutLocalBranch')
            ->with($this->tmpDir, 'main')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->anything(), $this->anything(), 'gig-456-feature')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('stashPop');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute([]);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
    }

    public function test_cleanup_without_ticket_removes_all_worktrees(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--cleanup' => true], ['interactive' => false]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Cleaning up 2 worktrees', $display);
        $this->assertStringContainsString('Removed 2 worktrees', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-foo');
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_without_ticket_when_no_worktrees(): void
    {
        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--cleanup' => true]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('nothing to clean up', $tester->getDisplay());
    }

    public function test_cleanup_with_ticket_removes_only_matching_worktree(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-1', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Removed worktree gig-1-foo', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-foo');
        $this->assertDirectoryExists($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_with_bare_number_normalizes_ticket_before_matching(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/cor-55-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig(defaultTeam: 'cor'));

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => '55', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Removed worktree cor-55-foo', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/cor-55-foo');
        $this->assertDirectoryExists($worktreesDir . '/gig-2-bar');
    }

    public function test_it_creates_a_new_branch_when_nothing_matches(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->stubNoTicketPrefixMatches();
        $this->gitRepositoryService->expects($this->any())->method('findBranchesContaining')->willReturn([]);
        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktreeWithNewBranch')
            ->with($this->tmpDir, $this->anything(), 'gig-123')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktree');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString("new branch 'gig-123' will be created", $tester->getDisplay());
        $this->assertStringContainsString('Fetching the latest integration branch from origin', $tester->getDisplay());
    }

    public function test_it_prefixes_bare_numbers_with_the_configured_default_team(): void
    {
        $this->setupConfigLoader($this->createMockConfig(defaultTeam: 'cor'));
        $this->preCreateWorktreeDirectory('cor-55');

        $searched = [];
        $prefixSearched = [];
        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturnCallback(function (string $path, string $prefix) use (&$prefixSearched): array {
                $prefixSearched[] = $prefix;
                return [];
            });
        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesContaining')
            ->willReturnCallback(function (string $path, string $needle) use (&$searched): array {
                $searched[] = $needle;
                return [];
            });
        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktreeWithNewBranch')
            ->with($this->anything(), $this->anything(), 'cor-55')
            ->willReturn(true);

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => '55']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertContains('cor-55', $prefixSearched);
        $this->assertContains('cor55', $searched);
        $this->assertContains('55', $searched);
    }

    public function test_it_uses_an_existing_remote_branch_when_given_its_exact_name(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('feat-retire-nova-flux');

        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->any())
            ->method('remoteTrackingBranchExists')
            ->with($this->tmpDir, 'feat/retire-nova-flux')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('findBranchesContaining')->willReturn([]);
        $this->gitRepositoryService->expects($this->never())->method('findBranchesForTicketPrefix');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->tmpDir, $this->stringContains('feat-retire-nova-flux'), 'feat/retire-nova-flux')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'feat/retire-nova-flux']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString("Using the requested branch 'feat/retire-nova-flux'", $tester->getDisplay());
        $this->assertStringNotContainsString('No existing branches found', $tester->getDisplay());
    }

    public function test_it_uses_an_existing_local_branch_when_given_its_exact_name(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('feat-local-only');

        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->tmpDir, $this->anything(), 'feat/local-only')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'feat/local-only']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString("Using the requested branch 'feat/local-only'", $tester->getDisplay());
    }

    public function test_it_uses_an_existing_remote_branch_instead_of_creating_one(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->with($this->tmpDir, 'gig-123')
            ->willReturn(['gig-123-fix-thing']);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn('gig-123-fix-thing');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->tmpDir, $this->anything(), 'gig-123-fix-thing')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'GIG-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
    }

    public function test_it_falls_back_to_the_hyphenless_spelling_when_searching(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->stubNoTicketPrefixMatches();
        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesContaining')
            ->willReturnCallback(fn (string $path, string $needle): array => $needle === 'gig123' ? ['gig123-old-style'] : []);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn('gig123-old-style');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->anything(), $this->anything(), 'gig123-old-style')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
    }

    public function test_it_reuses_a_local_branch_when_no_remote_matches(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->stubNoTicketPrefixMatches();
        $this->gitRepositoryService->expects($this->any())->method('findBranchesContaining')->willReturn([]);
        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(true);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->anything(), $this->anything(), 'gig-123')
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString("reusing the local branch 'gig-123'", $tester->getDisplay());
    }

    public function test_it_finds_a_local_branch_with_a_descriptive_suffix(): void
    {
        $branch = 'gig-2497-allow-defect-pins-to-be-assigned-to-specific-custom-report';

        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-2497');

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->with($this->tmpDir, 'gig-2497')
            ->willReturn([$branch]);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn($branch);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);

        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktree')
            ->with($this->anything(), $this->anything(), $branch)
            ->willReturn(true);
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-2497']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString('Searching branches for the ticket', $tester->getDisplay());
        $this->assertStringNotContainsString("a new branch 'gig-2497' will be created", $tester->getDisplay());
    }

    public function test_it_fails_when_all_matching_branches_are_checked_out_elsewhere(): void
    {
        $this->setupConfigLoader($this->createMockConfig());

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturn(['gig-2497-allow-defect-pins-to-be-assigned-to-specific-custom-report']);
        $this->gitRepositoryService->expects($this->once())
            ->method('selectBranchForWorktree')
            ->willThrowException(new \RuntimeException(
                'All matching branches are already checked out in other worktrees. '
                . 'Switch those worktrees off the branch or remove them before retrying.'
            ));

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-2497']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('already checked out in other worktrees', $tester->getDisplay());
    }

    public function test_it_reuses_an_existing_worktree(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturn(['gig-123-fix-thing']);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn('gig-123-fix-thing');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(true);

        $this->gitRepositoryService->expects($this->never())->method('addWorktree');
        $this->gitRepositoryService->expects($this->never())->method('addWorktreeWithNewBranch');

        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString('Reusing existing worktree', $tester->getDisplay());
    }

    public function test_it_only_creates_the_worktree_when_there_is_no_dev_environment(): void
    {
        $base = $this->createMockConfig();
        $this->setupConfigLoader(new NgramxConfig(
            version: '1.0',
            docker: $base->docker,
            setup: $base->setup,
            n8n: $base->n8n,
            devEnvironment: false,
        ));
        $this->preCreateWorktreeDirectory('gig-123');

        $this->stubNoTicketPrefixMatches();
        $this->gitRepositoryService->expects($this->any())->method('findBranchesContaining')->willReturn([]);
        $this->gitRepositoryService->expects($this->any())->method('localBranchExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(false);
        $this->gitRepositoryService->expects($this->once())
            ->method('addWorktreeWithNewBranch')
            ->willReturn(true);

        // No Docker, no environment startup.
        $this->dockerCompose->expects($this->never())->method('isServiceRunning');
        $this->commandOrchestrator->expects($this->never())->method('run');

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
        $this->assertStringContainsString('creating the worktree only', $tester->getDisplay());
    }

    public function test_it_runs_the_on_review_hook_when_a_worktree_is_ready(): void
    {
        mkdir($this->tmpDir . '/.ngramx');
        file_put_contents($this->tmpDir . '/.ngramx/config.yaml', <<<'YAML'
hooks:
  onReview:
    - command: "true"
      description: "Open Zed"
YAML);

        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturn(['gig-123-fix-thing']);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn('gig-123-fix-thing');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(true);
        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Running onReview hooks', $display);
        $this->assertStringContainsString('Open Zed', $display);
    }

    public function test_editor_flag_overrides_the_configured_hook(): void
    {
        mkdir($this->tmpDir . '/.ngramx');
        file_put_contents($this->tmpDir . '/.ngramx/config.yaml', <<<'YAML'
hooks:
  onReview:
    - command: "false"
      description: "Open Zed"
      ignore_failure: false
YAML);

        $this->setupConfigLoader($this->createMockConfig());
        $this->preCreateWorktreeDirectory('gig-123');

        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturn(['gig-123-fix-thing']);
        $this->gitRepositoryService->expects($this->any())
            ->method('selectBranchForWorktree')
            ->willReturn('gig-123-fix-thing');
        $this->gitRepositoryService->expects($this->any())->method('worktreeExists')->willReturn(true);
        $this->commandOrchestrator->expects($this->once())->method('run')->willReturn(1.0);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123', '--editor' => 'true']);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Running onReview hooks', $display);
        $this->assertStringNotContainsString('Open Zed', $display);
    }

    public function test_it_fails_when_fetch_fails(): void
    {
        $this->gitRepositoryService = $this->createMock(GitRepositoryService::class);
        $this->gitRepositoryService->expects($this->once())->method('fetchFromOrigin')->willReturn(false);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'gig-123']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Failed to fetch from origin', $tester->getDisplay());
    }

    public function test_list_shows_numbered_worktrees_with_branch_and_status(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $this->gitRepositoryService->expects($this->any())
            ->method('listWorktreeBranches')
            ->with($this->tmpDir)
            ->willReturn([
                $worktreesDir . '/gig-1-foo' => 'gig-1-fix-thing',
                $worktreesDir . '/gig-2-bar' => 'gig-2-another-thing',
            ]);

        // Neither worktree has a lock file, so neither is probed and both show
        // "stopped"; only the main checkout's state is asked of Docker.
        $this->dockerCompose->expects($this->any())
            ->method('isServiceRunning')
            ->willReturn(false);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--list' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Worktrees (2)', $display);
        $this->assertStringContainsString('gig-1-foo', $display);
        $this->assertStringContainsString('gig-2-bar', $display);
        $this->assertStringContainsString('gig-1-fix-thing', $display);
        $this->assertStringContainsString('gig-2-another-thing', $display);
        $this->assertStringContainsString('stopped', $display);
        $this->assertStringContainsString('--cleanup', $display);
    }

    public function test_list_shows_running_status_when_lock_and_service_are_up(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        $wtPath = $worktreesDir . '/gig-1-foo';
        mkdir($wtPath, 0755, true);
        // Simulate a running environment by writing a lock file.
        file_put_contents($wtPath . '/.ngramx.lock', json_encode([
            'namespace' => 'ngramx-gig-1-foo',
            'port_offset' => 1000,
            'started_at' => '2026-01-01T00:00:00+00:00',
            'no_host_mapping' => false,
            'herd_stopped' => false,
            'caddy_stopped' => false,
            'port_map' => null,
        ], JSON_PRETTY_PRINT));

        $this->setupConfigLoader($this->createMockConfig());

        $this->gitRepositoryService->expects($this->any())
            ->method('listWorktreeBranches')
            ->willReturn([$wtPath => 'gig-1-fix-thing']);

        $this->dockerCompose->expects($this->any())
            ->method('isServiceRunning')
            ->willReturn(true);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--list' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('running', $display);
        // The URL should reflect the port offset from the lock file.
        $this->assertStringContainsString(':1080', $display);
    }

    public function test_list_says_when_there_are_no_worktrees(): void
    {
        $this->setupConfigLoader($this->createMockConfig());
        $this->dockerCompose->expects($this->any())->method('isServiceRunning')->willReturn(false);

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--list' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('None yet', $display);
        $this->assertStringContainsString('ngramx worktree <ticket>', $display);
    }

    public function test_cleanup_without_an_argument_offers_a_choice(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        // Pick the second worktree from the list.
        $tester->setInputs(['1']);
        $exitCode = $tester->execute(['--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Which worktree do you want to remove?', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-2-bar');
        $this->assertDirectoryExists($worktreesDir . '/gig-1-foo');
    }

    public function test_cleanup_without_an_argument_can_still_remove_them_all(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        // "All worktrees" is the entry after the two worktrees.
        $tester->setInputs(['2']);
        $exitCode = $tester->execute(['--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('All worktrees (2)', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-foo');
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_all_removes_every_worktree_without_asking(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['--cleanup' => true, '--all' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringNotContainsString('Which worktree', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-foo');
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_can_be_cancelled_from_the_prompt(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        // "Cancel" is the last entry: one worktree, then "all", then "cancel".
        $tester->setInputs(['2']);
        $exitCode = $tester->execute(['--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(1, $exitCode, $display);
        $this->assertStringContainsString('Cancelled', $display);
        $this->assertDirectoryExists($worktreesDir . '/gig-1-foo');
    }

    public function test_cleanup_asks_which_one_when_the_argument_is_ambiguous(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-terrablock', 0755, true);
        mkdir($worktreesDir . '/gig-2-terrablock', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $tester->setInputs(['0']);
        $exitCode = $tester->execute(['ticket' => 'terrablock', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('matches 2 worktrees', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-terrablock');
        $this->assertDirectoryExists($worktreesDir . '/gig-2-terrablock');
    }

    public function test_cleanup_matches_a_fragment_of_the_worktree_name(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-invoice-pdf', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => 'invoice', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-1-invoice-pdf');
        $this->assertDirectoryExists($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_by_index_removes_the_indexed_worktree(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => '2', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Removed worktree gig-2-bar', $display);
        $this->assertStringContainsString('gig-2-bar', $display);
        // Worktree #1 (gig-1-foo) should still exist.
        $this->assertDirectoryExists($worktreesDir . '/gig-1-foo');
        $this->assertDirectoryDoesNotExist($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_by_index_preserves_ticket_matching_for_out_of_range_numbers(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/cor-55-foo', 0755, true);
        mkdir($worktreesDir . '/gig-2-bar', 0755, true);

        $this->setupConfigLoader($this->createMockConfig(defaultTeam: 'cor'));

        // "55" is out of range (only 2 worktrees), so it falls back to
        // ticket-based cleanup and normalises to "cor-55".
        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => '55', '--cleanup' => true]);

        $display = $tester->getDisplay();
        $this->assertSame(0, $exitCode, $display);
        $this->assertStringContainsString('Removed worktree cor-55-foo', $display);
        $this->assertDirectoryDoesNotExist($worktreesDir . '/cor-55-foo');
        $this->assertDirectoryExists($worktreesDir . '/gig-2-bar');
    }

    public function test_cleanup_by_out_of_range_index_errors(): void
    {
        $worktreesDir = $this->tmpDir . '/.ngramx/worktrees';
        mkdir($worktreesDir . '/gig-1-foo', 0755, true);

        $this->setupConfigLoader($this->createMockConfig());

        // "99" is numeric but out of range — and there's no ticket "99"
        // either, so the ticket-based cleanup should report no match.
        $tester = new CommandTester($this->createCommand());
        $exitCode = $tester->execute(['ticket' => '99', '--cleanup' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('No worktree matches', $tester->getDisplay());
    }

    private function stubNoTicketPrefixMatches(): void
    {
        $this->gitRepositoryService->expects($this->any())
            ->method('findBranchesForTicketPrefix')
            ->willReturn([]);
    }

    /**
     * Pre-create the worktree directory the command will derive, so the chdir
     * into it succeeds while addWorktree* stays mocked.
     */
    private function preCreateWorktreeDirectory(string $ticketSlug): void
    {
        $repoName = WorktreeIdentity::sanitizeSegment(basename($this->tmpDir));
        $folderName = WorktreeIdentity::folderName($ticketSlug, $repoName);
        mkdir($this->tmpDir . '/.ngramx/worktrees/' . $folderName, 0755, true);
    }

    private function createCommand(): WorktreeCommand
    {
        $urlResolver = $this->createMock(WorktreeUrlResolver::class);
        $urlResolver->expects($this->any())->method('resolve')->willReturn('http://localhost:80');

        $reconciler = $this->createMock(WorktreeOwnershipReconciler::class);
        $reconciler->expects($this->any())
            ->method('reconcile')
            ->willReturn(OwnershipReconcileResult::skipped('unit test'));

        $primer = $this->createMock(WorktreeDependencyPrimer::class);

        return new WorktreeCommand(
            $this->configLoader,
            $this->dockerCompose,
            $this->lockFile,
            $this->gitRepositoryService,
            $this->laravelService,
            $this->commandOrchestrator,
            ownershipReconciler: $reconciler,
            worktreeUrlResolver: $urlResolver,
            dependencyPrimer: $primer,
            hooksConfigLoader: new \Ngramx\Config\HooksConfigLoader(
                homeDirectory: sys_get_temp_dir() . '/ngramx-test-home-empty',
            ),
        );
    }

    private function setupConfigLoader(NgramxConfig $config): void
    {
        $this->configLoader->expects($this->any())
            ->method('findConfigFile')
            ->willReturn($this->tmpDir . '/ngramx.yml');

        $this->configLoader->expects($this->any())
            ->method('load')
            ->willReturn($config);
    }

    private function createMockConfig(string $defaultTeam = 'gig'): NgramxConfig
    {
        return new NgramxConfig(
            version: '1.0',
            docker: new DockerConfig(
                composeFile: 'docker-compose.yml',
                primaryService: 'app',
                appUrl: 'http://localhost:80',
                waitFor: [],
            ),
            setup: new SetupConfig(preStart: [], initialize: []),
            n8n: new N8nConfig(workflowsDir: './.n8n'),
            commands: [
                'fresh' => new CommandDefinition(command: 'php artisan migrate:fresh --seed', description: 'Reset'),
            ],
            defaultTeam: $defaultTeam,
        );
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
