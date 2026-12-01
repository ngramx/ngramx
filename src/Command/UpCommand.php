<?php

declare(strict_types=1);

namespace Ngramx\Command;

use Ngramx\Caddy\CaddyService;
use Ngramx\Config\ConfigLoader;
use Ngramx\Config\EnvFileSeeder;
use Ngramx\Config\Exception\ConfigException;
use Ngramx\Config\HooksConfigLoader;
use Ngramx\Config\LockFile;
use Ngramx\Config\LockFileData;
use Ngramx\Config\Schema\HookEvent;
use Ngramx\Docker\ComposeOverrideGenerator;
use Ngramx\Docker\DockerCompose;
use Ngramx\Docker\DockerLauncher;
use Ngramx\Docker\Exception\ServiceNotHealthyException;
use Ngramx\Docker\HostPortMap;
use Ngramx\Docker\NamespaceResolver;
use Ngramx\Docker\PortOffsetManager;
use Ngramx\Docker\PortPublishFailure;
use Ngramx\Herd\HerdService;
use Ngramx\Hooks\HookRunner;
use Ngramx\Host\EtcHostsHint;
use Ngramx\Http\EndpointUrls;
use Ngramx\Orchestrator\SetupOrchestrator;
use Ngramx\Output\OutputFormatter;
use Ngramx\Postmaclone\Connect\PostmacloneConnectLock;
use Ngramx\Postmaclone\Connect\PostmacloneConnectService;
use Ngramx\Postmaclone\Exception\PostmacloneException;
use Ngramx\Postmaclone\PostmacloneDoctor;
use Ngramx\Postmaclone\PostmacloneService;
use Ngramx\Tls\CertInspector;
use Ngramx\Worktree\WorktreeGitMount;
use Ngramx\Worktree\WorktreeOwnershipReconciler;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Process\Process;

class UpCommand extends Command
{
    private const NO_DEV_ENVIRONMENT_MESSAGE = 'This project has no dev environment (dev_environment: false in ngramx.yml); nothing to do.';

    private readonly CertInspector $certInspector;
    private readonly WorktreeOwnershipReconciler $ownershipReconciler;
    private readonly HooksConfigLoader $hooksConfigLoader;
    private readonly HookRunner $hookRunner;

    public function __construct(
        private readonly ConfigLoader $configLoader,
        private readonly SetupOrchestrator $setupOrchestrator,
        private readonly LockFile $lockFile,
        private readonly NamespaceResolver $namespaceResolver,
        private readonly PortOffsetManager $portOffsetManager,
        private readonly ComposeOverrideGenerator $overrideGenerator,
        private readonly DockerCompose $dockerCompose,
        private readonly HerdService $herdService,
        private readonly CaddyService $caddyService,
        private readonly DockerLauncher $dockerLauncher,
        ?CertInspector $certInspector = null,
        ?WorktreeOwnershipReconciler $ownershipReconciler = null,
        private readonly PostmacloneService $postmacloneService = new PostmacloneService(),
        private readonly PostmacloneConnectService $postmacloneConnectService = new PostmacloneConnectService(),
        ?HooksConfigLoader $hooksConfigLoader = null,
        ?HookRunner $hookRunner = null,
    ) {
        parent::__construct();
        $this->certInspector = $certInspector ?? new CertInspector();
        $this->ownershipReconciler = $ownershipReconciler ?? new WorktreeOwnershipReconciler();
        $this->hooksConfigLoader = $hooksConfigLoader ?? new HooksConfigLoader();
        $this->hookRunner = $hookRunner ?? new HookRunner();
    }

    protected function configure(): void
    {
        $this
            ->setName('up')
            ->setDescription('Set up the development environment')
            ->addOption('namespace', null, InputOption::VALUE_REQUIRED, 'Custom container namespace prefix')
            ->addOption('port-offset', null, InputOption::VALUE_REQUIRED, 'Port offset to add to all exposed ports')
            ->addOption('avoid-conflicts', null, InputOption::VALUE_NONE, 'Automatically avoid container and port conflicts')
            ->addOption('no-host-mapping', null, InputOption::VALUE_NONE, 'Do not expose container ports to the host')
            ->addOption('no-wait', null, InputOption::VALUE_NONE, 'Skip health checks')
            ->addOption('skip-init', null, InputOption::VALUE_NONE, 'Skip initialize commands')
            ->addOption('stop-herd', null, InputOption::VALUE_NONE, 'Stop Laravel Herd (nginx) and any Caddy process on ports 80/443 before starting Docker')
            ->addOption('rebuild', null, InputOption::VALUE_NONE, 'Force rebuild of Docker images before starting')
            ->addOption('timeout', null, InputOption::VALUE_REQUIRED, 'Timeout in seconds for Docker Compose operations')
            ->addOption('no-verify', null, InputOption::VALUE_NONE, 'Skip post-start verification (HTTP probe of docker.app_url and other sanity checks)')
            ->addOption('no-prompt-secure', null, InputOption::VALUE_NONE, 'Do not offer to run `ngramx secure` when a self-signed dev cert is detected')
            ->addOption('postmaclone', null, InputOption::VALUE_NONE, 'After the stack is up, create a Postmaclone clone (stops compose db, aliases network name db; runs doctor first; skips on blocking failures without failing up)')
            ->addOption('anon', null, InputOption::VALUE_NONE, 'Connect to the shared anonymized hosted DB (postmaclone.shared) before compose starts; ngramx down disconnects automatically; on Codabyte this also runs when shared is configured and NGRAMX_TRUSTED_DB_EGRESS=1');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formatter = new OutputFormatter($output);

        try {
            $formatter->welcome();

            // Projects declaring `dev_environment: false` have no stack to start.
            $configPath = $this->configLoader->findConfigFile();
            if ($this->configLoader->declaresNoDevEnvironment($configPath)) {
                $formatter->info(self::NO_DEV_ENVIRONMENT_MESSAGE);

                return Command::SUCCESS;
            }

            // Ensure the Docker daemon is running, launching it automatically
            // (Docker Desktop on macOS/Windows/WSL, or the systemd unit on
            // Linux) when it isn't.
            if (!$this->dockerLauncher->ensureRunning($formatter)) {
                $formatter->error('Docker is not running. Please start Docker and re-run `ngramx up`.');
                return Command::FAILURE;
            }

            // Check if already running
            if ($this->lockFile->exists()) {
                $formatter->error('Environment already running in this directory.');
                $formatter->info('Use "ngramx down" to stop it first.');
                return Command::FAILURE;
            }

            // Load configuration
            $config = $this->configLoader->load($configPath);
            $projectRoot = dirname($configPath);

            $formatter->info("Loaded configuration from: $configPath");

            // Show config warnings after loading
            $app = $this->getApplication();
            if ($app instanceof \Ngramx\Application) {
                $warnings = $app->getConfigWarnings();
                if ($warnings !== []) {
                    $formatter->getOutput()->writeln('');
                    foreach ($warnings as $warning) {
                        $formatter->warning("⚠ $warning");
                    }
                }
            }

            $anonRequested = (bool) $input->getOption('anon');
            if ($anonRequested && $input->getOption('postmaclone')) {
                $formatter->error(
                    'The --anon and --postmaclone options cannot be used together. '
                    . 'Use --anon for the shared hosted DB, or --postmaclone for a local ephemeral clone.'
                );

                return Command::FAILURE;
            }

            // Gate --postmaclone before starting Docker so a broken op/S3 setup
            // skips the clone instead of failing the whole up (lock still written).
            $runPostmaclone = false;
            if ($input->getOption('postmaclone')) {
                $runPostmaclone = $this->postmacloneDoctorAllowsClone($formatter, $config, $projectRoot);
            }

            $runSharedConnect = $this->postmacloneConnectService->shouldAutoConnectOnUp(
                $config,
                $anonRequested,
            );
            $sharedAnonConnectOnUp = false;
            if ($runSharedConnect) {
                $connected = $this->runSharedConnectBeforeUp($formatter, $config, $projectRoot);
                $sharedAnonConnectOnUp = $anonRequested && $connected;
            }

            // Determine namespace early (needed for stale container detection)
            $namespace = $this->resolveNamespace($input, $formatter);

            // Check for stale containers (containers exist but no lock file)
            // This can happen if a previous run failed before writing the lock file
            if ($namespace !== null) {
                $this->cleanupStaleContainers($config, $formatter, $namespace);
            }

            // Determine port offset and host mapping
            $noHostMapping = $input->getOption('no-host-mapping');
            $portOffset = $noHostMapping ? 0 : $this->resolvePortOffset($input, $config->docker->composeFile, $formatter);

            if ($noHostMapping) {
                $formatter->info('Host port mapping disabled - containers will not expose ports');
            }

            // Resolve individual host-port conflicts on the ports we will
            // actually publish (base + offset). Worktrees always carry a
            // global offset; a high compose port (hydra 56306 + 8200 = 64506)
            // still has to move when Windows has reserved it. Only the
            // unpublishable ports are remapped — a redis conflict must not
            // push the web service off its offset HTTP port.
            $portMap = [];
            if (!$noHostMapping) {
                $portMap = $this->resolvePortConflicts($config->docker->composeFile, $formatter, $portOffset);
            }

            // Generate override file if port offset is needed, using namespace, no host
            // mapping, or when running from a linked git worktree (which needs the parent
            // repo's git dir bind-mounted in so git resolves inside containers).
            $worktreeRoot = dirname($configPath);
            $inWorktree = (new WorktreeGitMount())->resolve($worktreeRoot) !== null;
            $needsOverride = $portOffset > 0
                || $namespace !== null
                || $noHostMapping
                || $inWorktree
                || $portMap !== []
                || (new PostmacloneConnectLock($projectRoot))->exists();
            if ($needsOverride) {
                $this->overrideGenerator->generate($config->docker->composeFile, $portOffset, $namespace, $noHostMapping, $portMap);
            }

            // Point `docker.env` / `docker.endpoints.*.env` at the URLs this
            // stack will listen on before compose reads .env — it interpolates
            // `${VAR}` at start, and a Vite dev server bakes VITE_* in at boot.
            // (`review --worktree` re-seeds afterwards if the probe upgrades a
            // hostname to the "<folder>.localhost" family.)
            $this->seedEndpointEnv($projectRoot, $config->docker, EndpointUrls::shifted($config->docker, $portOffset, $portMap), $formatter);

            // Detect if we're in a worktree so SetupOrchestrator can restore
            // parent auth.json after pre_start hooks and before Docker starts.
            $worktreeParentRepo = $this->detectWorktreeParent($projectRoot);

            // Free host ports 80/443 when requested (Herd uses nginx; Caddy is a separate common listener)
            $herdStopped = false;
            $caddyStopped = false;
            if ($input->getOption('stop-herd')) {
                if ($this->herdService->isInstalled()) {
                    $formatter->info('Stopping Herd services...');
                    $this->herdService->stop();
                    $herdStopped = true;
                    $formatter->info('Herd services stopped');
                } else {
                    $formatter->warning('Herd is not installed — skipping Herd shutdown');
                }

                $caddyCount = $this->caddyService->stopListenersOnPorts([80, 443]);
                if ($caddyCount > 0) {
                    $caddyStopped = true;
                    $formatter->info($caddyCount === 1
                        ? 'Stopped 1 Caddy process listening on ports 80 or 443'
                        : "Stopped {$caddyCount} Caddy processes listening on ports 80 or 443");
                }
            }

            // Run setup through orchestrator
            $timeoutOption = $input->getOption('timeout');
            $timeout = $timeoutOption !== null ? (int) $timeoutOption : null;

            // Write the lock as soon as the namespaced/offset stack is up —
            // before (and regardless of) the URL probe. A DNS miss on WSL must
            // not leave `ngramx shell` looking at the default compose project.
            $lockWritten = false;
            $writeLock = function () use (
                &$lockWritten,
                $needsOverride,
                $herdStopped,
                $caddyStopped,
                $sharedAnonConnectOnUp,
                $namespace,
                $portOffset,
                $noHostMapping,
                &$portMap,
                $formatter,
                $output,
            ): void {
                if ($lockWritten || (!$needsOverride && !$herdStopped && !$caddyStopped && !$sharedAnonConnectOnUp)) {
                    return;
                }

                $this->lockFile->write(new LockFileData(
                    namespace: $namespace,
                    portOffset: $portOffset > 0 ? $portOffset : null,
                    startedAt: date('c'),
                    noHostMapping: $noHostMapping,
                    herdStopped: $herdStopped,
                    caddyStopped: $caddyStopped,
                    portMap: $portMap,
                    sharedAnonConnectOnUp: $sharedAnonConnectOnUp,
                ));
                $lockWritten = true;
                $output->writeln('');
                $formatter->info('Instance details saved to .ngramx.lock');
            };

            $result = $this->setupOrchestrator->setup(
                $config,
                $input->getOption('no-wait'),
                $input->getOption('skip-init'),
                $namespace,
                $portOffset,
                $input->getOption('rebuild'),
                $timeout,
                !$input->getOption('no-verify'),
                $portMap,
                dirname($configPath),
                $writeLock,
                $this->portPublishRecovery(
                    $config->docker->composeFile,
                    $portOffset,
                    $namespace,
                    $noHostMapping,
                    $formatter,
                    $portMap,
                ),
                afterPreStart: null,
                worktreeParentRepo: $worktreeParentRepo,
            );

            // Tests (and any caller that does not invoke onReady) still persist
            // the lock after a successful setup.
            $writeLock();

            // In a linked worktree the container's root entrypoint (composer
            // install, migrations, ...) has just written runtime files as root,
            // leaving storage/ and bootstrap/cache un-writable for the non-root
            // runtime user — which surfaces as Laravel "Permission denied" on
            // storage or the tempnam() fallback notice from Filesystem::replace().
            // Hand those files back to the developer's uid now that the entrypoint
            // has finished. `review` does this too, but plain `up` (and every
            // restart) must as well, or ownership drifts back to root.
            if ($inWorktree) {
                $this->reconcileWorktreeOwnership($worktreeRoot, $formatter);
            }

            // Display completion summary with port information
            $this->displayCompletionSummary($formatter, $result['time'], $config, $portOffset, $portMap);

            // Inspect the TLS cert (if any) and either reassure the user it's
            // browser-trusted or offer to upgrade self-signed -> mkcert via
            // `ngramx secure`. Non-interactive shells just get the warning.
            $this->reviewTlsCertificate($formatter, $input, $output, $configPath, $config);

            if ($runPostmaclone) {
                $this->runPostmacloneAfterUp($formatter, $config, $projectRoot);
            }

            $urls = EndpointUrls::shifted($config->docker, $portOffset, $portMap);
            $hookContext = [
                'path' => $resolvedProjectRoot = realpath($projectRoot) ?: $projectRoot,
                'project_path' => $resolvedProjectRoot,
                'url' => $urls->primary,
                'repository_path' => $resolvedProjectRoot,
            ];
            foreach ($urls->all() as $name => $url) {
                $hookContext['url.' . $name] = $url;
            }
            $hooksOk = $this->runConfiguredHooks(
                $resolvedProjectRoot,
                $hookContext,
                $resolvedProjectRoot,
                $formatter,
            );
            if (!$hooksOk) {
                return Command::FAILURE;
            }

            return Command::SUCCESS;
        } catch (ConfigException $e) {
            $formatter->error("Configuration error: {$e->getMessage()}");
            return Command::FAILURE;
        } catch (ServiceNotHealthyException $e) {
            $formatter->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $formatter->error("Error: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    /**
     * Run Postmaclone doctor before Docker starts. Returns whether clone creation
     * should proceed. Blocking failures skip the clone; `up` still continues.
     */
    private function postmacloneDoctorAllowsClone(
        OutputFormatter $formatter,
        \Ngramx\Config\Schema\NgramxConfig $config,
        string $projectRoot,
    ): bool {
        $formatter->getOutput()->writeln('');
        $formatter->info('Postmaclone doctor (preflight for --postmaclone)…');

        $diagnosis = (new PostmacloneDoctor())->diagnose($config, $projectRoot);
        foreach ($diagnosis['checks'] as $check) {
            if ($check['ok']) {
                $formatter->success($check['message']);
            } elseif ($check['blocking']) {
                $formatter->warning($check['message']);
            } else {
                $formatter->info($check['message']);
            }
        }
        foreach ($diagnosis['next_steps'] as $step) {
            $formatter->info($step);
        }

        if (!$diagnosis['ok']) {
            $formatter->warning(
                'Postmaclone doctor reported blocking issues — skipping clone. '
                . 'Environment will still come up. Fix and run: ngramx postmaclone doctor'
            );

            return false;
        }

        $formatter->success('Postmaclone doctor OK — clone will run after the stack is up');

        return true;
    }

    /**
     * Provision a Postmaclone clone once the compose network exists, merging
     * DB_* into any existing docker-compose.override.yml (ports/namespace kept).
     *
     * Failures are warnings only — they must not fail `ngramx up` or undo the lock.
     */
    private function runPostmacloneAfterUp(
        OutputFormatter $formatter,
        \Ngramx\Config\Schema\NgramxConfig $config,
        string $projectRoot,
    ): void {
        $formatter->getOutput()->writeln('');
        $formatter->welcome('Post Maclone');
        $formatter->warning('Anonymization rules are project-owned. Never point this at production for in-place writes.');

        try {
            $from = $this->postmacloneService->resolveFrom(null, $config, $projectRoot);
            $mismatch = $this->postmacloneService->engineMismatchWarning($config);
            if ($mismatch !== null) {
                $formatter->warning($mismatch);
            }

            $result = $this->postmacloneService->create(
                config: $config,
                projectRoot: $projectRoot,
                from: $from,
                replace: true,
                keepDownload: false,
                strict: false,
                label: null,
                bindEnv: true,
            );
        } catch (PostmacloneException $e) {
            $formatter->warning('Postmaclone failed (stack is still up): ' . $e->getMessage());
            $formatter->info('Retry with: ngramx postmaclone --replace');

            return;
        } catch (\Throwable $e) {
            $formatter->warning('Postmaclone failed (stack is still up): ' . $e->getMessage());
            $formatter->info('Retry with: ngramx postmaclone --replace');

            return;
        }

        foreach ($result['warnings'] as $warning) {
            $formatter->warning($warning);
        }

        $lock = $result['lock'];
        $formatter->success("Post Maclone ready (expires {$lock->expiresAt})");
        $formatter->info('  DATABASE_URL=' . $lock->databaseUrl);
        if ($lock->envBackupPath) {
            $formatter->info('  .env DB_* updated (backup: ' . $lock->envBackupPath . ')');
        }
        $formatter->info('  Tear down when finished: ngramx postmaclone down');
    }

    /**
     * Connect to the shared hosted anonymized DB before compose starts so
     * docker-compose.override.yml can add host.docker.internal for tunnel mode.
     *
     * Failures are warnings only — they must not fail `ngramx up`.
     */
    private function runSharedConnectBeforeUp(
        OutputFormatter $formatter,
        \Ngramx\Config\Schema\NgramxConfig $config,
        string $projectRoot,
    ): bool {
        $formatter->getOutput()->writeln('');
        $formatter->welcome('Post Maclone shared DB');

        try {
            $result = $this->postmacloneConnectService->connect(
                config: $config,
                projectRoot: $projectRoot,
                bindEnv: true,
                strict: false,
                replace: true,
                probe: true,
            );
        } catch (PostmacloneException $e) {
            $formatter->warning('Shared DB connect failed (stack is still up): ' . $e->getMessage());
            $formatter->info('Retry with: ngramx postmaclone connect');

            return false;
        } catch (\Throwable $e) {
            $formatter->warning('Shared DB connect failed (stack is still up): ' . $e->getMessage());
            $formatter->info('Retry with: ngramx postmaclone connect');

            return false;
        }

        foreach ($result['warnings'] as $warning) {
            $formatter->warning($warning);
        }

        $lock = $result['lock'];
        $formatter->success('Connected to shared anonymized database');
        $formatter->info('  IDE: ' . $lock->ideHost . ':' . $lock->idePort . ' / ' . $lock->database);
        if ($lock->envBackupPath) {
            $formatter->info('  .env DB_* updated (backup: ' . $lock->envBackupPath . ')');
        }
        $formatter->info('  Disconnect: ngramx postmaclone disconnect');

        return true;
    }

    /**
     * @param array<string, string> $context
     */
    private function runConfiguredHooks(
        string $projectRoot,
        array $context,
        string $defaultCwd,
        OutputFormatter $formatter,
    ): bool {
        try {
            $hooks = $this->hooksConfigLoader->load($projectRoot);
        } catch (ConfigException $e) {
            $formatter->error('Hooks configuration error: ' . $e->getMessage());

            return false;
        }

        return $this->hookRunner->run(
            $hooks,
            HookEvent::EnvironmentUp,
            $context,
            $defaultCwd,
            $formatter,
        );
    }

    /**
     * Hand the worktree's bind-mounted files back to the developer's uid/gid so
     * the container's non-root runtime user can write storage/ and
     * bootstrap/cache. See {@see WorktreeOwnershipReconciler} for why this is
     * keyed off the developer's checkout rather than the Ngramx process uid.
     */
    private function reconcileWorktreeOwnership(string $worktreeRoot, OutputFormatter $formatter): void
    {
        $result = $this->ownershipReconciler->reconcile($worktreeRoot);

        if ($result->isReconciled()) {
            $formatter->info('Reconciled worktree file ownership to the developer user');

            return;
        }

        if ($result->isFailed()) {
            // Non-fatal: the environment is still usable. Point at the manual fix
            // so a later "Permission denied" writing storage is easy to resolve.
            $formatter->warning(
                'Could not normalise worktree file ownership. If you hit a "Permission denied" '
                . "writing storage/logs, run:\n  sudo chown -R {$result->uid}:{$result->gid} {$worktreeRoot}"
            );
        }
    }

    /**
     * Resolve the namespace from input options
     * Returns null for default mode (no namespace isolation)
     */
    private function resolveNamespace(InputInterface $input, OutputFormatter $formatter): ?string
    {
        $avoidConflicts = $input->getOption('avoid-conflicts');
        $namespaceOption = $input->getOption('namespace');

        if ($namespaceOption !== null) {
            // Use explicit namespace
            $this->namespaceResolver->validate($namespaceOption);
            return $namespaceOption;
        }

        if ($avoidConflicts) {
            // Auto-generate namespace from directory
            $namespace = $this->namespaceResolver->deriveFromDirectory();
            $formatter->info("Auto-generated namespace: {$namespace}");
            return $namespace;
        }

        // Default mode: no namespace isolation
        return null;
    }

    /**
     * Resolve the port offset from input options
     */
    private function resolvePortOffset(InputInterface $input, string $composeFile, OutputFormatter $formatter): int
    {
        $avoidConflicts = $input->getOption('avoid-conflicts');
        $portOffsetOption = $input->getOption('port-offset');

        if ($portOffsetOption !== null) {
            // Use explicit port offset
            $offset = (int) $portOffsetOption;
            if ($offset < 0) {
                throw new \InvalidArgumentException('Port offset must be a positive integer');
            }
            return $offset;
        }

        if ($avoidConflicts) {
            // Auto-allocate port offset
            $basePorts = $this->portOffsetManager->extractBasePorts($composeFile);
            if (empty($basePorts)) {
                return 0; // No ports to offset
            }

            $formatter->info('Scanning for available ports...');
            $offset = $this->portOffsetManager->findAvailableOffset($basePorts);

            if ($offset > 0) {
                $formatter->info("Port offset allocated: +{$offset}");
            }

            return $offset;
        }

        // No port offset by default
        return 0;
    }

    /**
     * Detect host port conflicts on the ports we will actually publish
     * (compose base + any global offset) and resolve them individually —
     * only the unpublishable ports move, and the remap is announced.
     *
     * @return array<int, int> wanted host port => replacement port
     */
    private function resolvePortConflicts(string $composeFile, OutputFormatter $formatter, int $portOffset = 0): array
    {
        $basePorts = $this->portOffsetManager->extractBasePorts($composeFile);
        if ($basePorts === []) {
            return [];
        }

        $wanted = array_values(array_unique(array_map(
            static fn (int $port): int => $port + $portOffset,
            $basePorts,
        )));

        $portMap = $this->portOffsetManager->resolvePortConflicts($wanted);
        if ($portMap === []) {
            return [];
        }

        $formatter->info(count($portMap) === 1
            ? 'Port conflict detected — resolved automatically:'
            : count($portMap) . ' port conflicts detected — resolved automatically:');
        foreach ($portMap as $from => $to) {
            $formatter->info("  {$from} cannot be published — using {$to} instead");
        }

        return $portMap;
    }

    /**
     * Remap any host port Docker Desktop refused to publish, rewrite the
     * override, and return the updated map so the URL probe and lock file
     * follow the replacement.
     *
     * @param array<int, int> $portMap
     * @return callable(string): ?array<int, int>
     */
    private function portPublishRecovery(
        string $composeFile,
        int $portOffset,
        ?string $namespace,
        bool $noHostMapping,
        OutputFormatter $formatter,
        array &$portMap,
    ): callable {
        return function (string $message) use (
            $composeFile,
            $portOffset,
            $namespace,
            $noHostMapping,
            $formatter,
            &$portMap,
        ): ?array {
            $failed = PortPublishFailure::parsePorts($message);
            if ($failed === []) {
                return null;
            }

            $basePorts = $this->portOffsetManager->extractBasePorts($composeFile);
            $claimed = array_values(array_unique(array_merge(
                array_map(static fn (int $port): int => $port + $portOffset, $basePorts),
                array_values($portMap),
            )));

            // The `docker ps` snapshot taken before the first start predates
            // anything Docker restarted since; pick replacements from fresh data.
            // Only the failed ports are re-pointed here (not a blanket rescan):
            // containers this very run already started legitimately hold their
            // own ports. Compose reports one failure at a time, so the caller
            // retries until every clashing port has been moved.
            $this->portOffsetManager->refresh();

            foreach ($failed as $port) {
                $replacement = $this->portOffsetManager->allocateReplacement($port, $claimed);
                // Re-point the post-offset original, not the current
                // replacement. generate() / URL shifting look up the original
                // (56306+8200 → 64506), so a second-key {14506: 14606} would
                // leave the override publishing the port that just 500'd.
                $portMap = HostPortMap::repointFailed($portMap, $port, $replacement);
                $claimed[] = $port;
                $claimed[] = $replacement;
                $formatter->warning("Docker could not publish port {$port} — remapped to {$replacement}");
            }

            $this->overrideGenerator->generate($composeFile, $portOffset, $namespace, $noHostMapping, $portMap);

            return $portMap;
        };
    }

    /**
     * Display completion summary with port information
     *
     * @param array<int, int> $portMap
     */
    private function displayCompletionSummary(
        OutputFormatter $formatter,
        float $totalTime,
        \Ngramx\Config\Schema\NgramxConfig $config,
        int $portOffset,
        array $portMap = []
    ): void {
        $output = $formatter->getOutput();
        $output->writeln('');
        $output->writeln(sprintf('<fg=#7D55C7>✨ Environment ready in %.1fs!</>', $totalTime));
        $output->writeln('');

        // Display URL with port offset if applicable
        if (isset($config->docker->appUrl) && !empty($config->docker->appUrl)) {
            // EndpointUrls (via UrlPortOffset) handles both explicit (`:443`)
            // and implicit (https://host) ports; the old inline regex only
            // matched the explicit form, so URLs that relied on the scheme
            // default were silently shown un-shifted.
            $urls = EndpointUrls::shifted($config->docker, $portOffset, $portMap);

            $output->writeln(sprintf('<fg=green>→</> Access at: <fg=cyan>%s</>', $urls->primary));
            // Additional endpoints (PWA, API, supplier site…) each get a line so
            // the developer can see every origin this stack serves.
            $width = max(array_map('strlen', array_keys($urls->endpoints)) ?: [0]);
            foreach ($urls->endpoints as $name => $url) {
                $output->writeln(sprintf('<fg=green>→</> %s: <fg=cyan>%s</>', str_pad($name, $width), $url));
            }
            $output->writeln('');

            $hostsLines = [];
            foreach ($urls->all() as $url) {
                $line = EtcHostsHint::suggestedHostsLine($url);
                if ($line !== null) {
                    $hostsLines[$line] = true;
                }
            }
            if ($hostsLines !== []) {
                $formatter->warning(count($hostsLines) === 1
                    ? 'This hostname does not resolve on your machine yet (normal for made-up dev domains).'
                    : 'These hostnames do not resolve on your machine yet (normal for made-up dev domains).');
                $formatter->info('Add to /etc/hosts so your browser can open the URL(s):');
                foreach (array_keys($hostsLines) as $line) {
                    $formatter->info('  '.$line);
                }
                $output->writeln('');
            }
        }
    }

    /**
     * Write `docker.env` / `docker.endpoints.*.env` into the project's env
     * file(s), expanded against $urls. Only the listed keys are touched.
     */
    private function seedEndpointEnv(
        string $projectRoot,
        \Ngramx\Config\Schema\DockerConfig $docker,
        EndpointUrls $urls,
        OutputFormatter $formatter,
    ): void {
        $files = $urls->envFiles($docker);
        if ($files === []) {
            return;
        }

        foreach ((new EnvFileSeeder())->seed($projectRoot, $files) as $file) {
            $formatter->info(sprintf('Set %s in %s', implode(', ', array_keys($files[$file])), $file));
        }
    }

    /**
     * After a successful start, look at the cert in `docker.ssl_path` and
     * either:
     *   - say nothing if there's no cert (the project probably isn't using
     *     TLS, or its proxy generates one at runtime — not our concern);
     *   - say nothing if the cert is mkcert-signed (browser will trust it);
     *   - print a one-line warning if the cert is self-signed AND we can't
     *     do better (mkcert not installed, or `--no-prompt-secure` was set,
     *     or we're not on a TTY);
     *   - print the warning AND offer to run `ngramx secure` interactively
     *     when mkcert is installed and we have a TTY.
     */
    private function reviewTlsCertificate(
        OutputFormatter $formatter,
        InputInterface $input,
        OutputInterface $output,
        string $configPath,
        \Ngramx\Config\Schema\NgramxConfig $config,
    ): void {
        $info = $this->certInspector->inspectForAppUrl(
            $config->docker->appUrl,
            dirname($configPath),
            $config->docker->sslPath,
        );

        if ($info === null || $info->isBrowserTrusted()) {
            return;
        }

        if (!$info->isSelfSigned) {
            return;
        }

        $output->writeln('');
        $formatter->warning(sprintf(
            '⚠ The SSL certificate at %s is self-signed (issuer: %s).',
            $config->docker->appUrl,
            $info->describeIssuer(),
        ));
        $formatter->info('Your browser will warn or refuse to load this URL.');

        $mkcertInstalled = $this->isMkcertInstalled();
        if (!$mkcertInstalled) {
            $formatter->info('Install mkcert and re-run `ngramx secure` to get a browser-trusted cert:');
            $formatter->info('  https://github.com/FiloSottile/mkcert');
            return;
        }

        if ($input->getOption('no-prompt-secure') || !$input->isInteractive()) {
            $formatter->info('Run `ngramx secure` to upgrade to a browser-trusted cert.');
            return;
        }

        $helper = $this->getHelper('question');
        \assert($helper instanceof QuestionHelper);
        $question = new ConfirmationQuestion(
            '<fg=yellow>Generate a browser-trusted cert now using mkcert? (y/N) </>',
            false,
        );

        if (!$helper->ask($input, $output, $question)) {
            $formatter->info('Skipped. You can run `ngramx secure` manually any time.');
            return;
        }

        $secure = $this->getApplication()?->find('secure');
        if ($secure === null) {
            $formatter->error('Internal error: `ngramx secure` command is not registered.');
            return;
        }

        $output->writeln('');
        $exit = $secure->run(new ArrayInput([]), $output);
        if ($exit !== Command::SUCCESS) {
            $formatter->warning('`ngramx secure` did not complete successfully. Run it manually for details.');
            return;
        }

        $formatter->info('You may need to restart your browser for the new CA to take effect.');
    }

    /**
     * Lightweight `which mkcert` check, matched with SecureCommand's behaviour.
     */
    private function isMkcertInstalled(): bool
    {
        $process = new Process(['which', 'mkcert']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    /**
     * Clean up stale containers from previous failed runs
     */
    private function cleanupStaleContainers(
        \Ngramx\Config\Schema\NgramxConfig $config,
        OutputFormatter $formatter,
        string $namespace
    ): void {
        // Check if containers exist with this namespace
        $command = ['docker', 'ps', '-a', '--filter', "name={$namespace}", '--format', '{{.Names}}'];
        $process = new Process($command);
        $process->run();

        if ($process->isSuccessful() && !empty(trim($process->getOutput()))) {
            $formatter->warning('Found containers from previous failed run. Cleaning up...');

            // Use docker-compose down to clean up properly
            try {
                $overrideFile = dirname($config->docker->composeFile) . '/docker-compose.override.yml';
                if (file_exists($overrideFile)) {
                    // Use the existing override file if present
                    $this->dockerCompose->down($config->docker->composeFile, false, $namespace);
                    $this->overrideGenerator->cleanup($config->docker->composeFile);
                } else {
                    // Just remove containers without override file
                    $this->dockerCompose->down($config->docker->composeFile, false, $namespace);
                }

                // Wait a moment for ports to be fully released
                usleep(500000); // 500ms

                $formatter->info('Cleanup complete');
            } catch (\Exception $e) {
                // If cleanup fails, just warn but continue
                $formatter->warning('Could not fully clean up containers: ' . $e->getMessage());
            }
        }
    }

    /**
     * Detect if the current directory is a worktree and return the parent
     * repository path, or null if not in a worktree.
     */
    private function detectWorktreeParent(string $projectRoot): ?string
    {
        // Worktrees live under .ngramx/worktrees/[folder]
        if (!preg_match('#^(.+)/\.ngramx/worktrees/[^/]+$#', $projectRoot, $matches)) {
            return null;
        }

        $parentRepo = $matches[1];
        if (!is_dir($parentRepo)) {
            return null;
        }

        return $parentRepo;
    }
}
