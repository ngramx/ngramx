<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

use Ngramx\Git\GitRepositoryService;

/**
 * Maps Claude/Cursor/git hook events onto state-machine emits with mode gating,
 * trivial-turn filtering, and Stop debounce.
 */
final class HookHandler
{
    /** @var list<string> */
    private const MODIFYING_TOOLS = [
        'Edit', 'Write', 'NotebookEdit', 'MultiEdit',
        'edit', 'write', 'strreplace', 'ApplyPatch',
    ];

    /** @var (callable(string, string, int): void)|null */
    private $spawner;

    /**
     * @param (callable(string, string, int): void)|null $spawner
     */
    public function __construct(
        private readonly EventEmitter $emitter,
        private readonly HookStateStore $store,
        private readonly TicketKeyResolver $ticketResolver = new TicketKeyResolver(),
        private readonly GitRepositoryService $git = new GitRepositoryService(),
        ?callable $spawner = null,
        private readonly int $stopGraceSeconds = HookStateStore::STOP_GRACE_SECONDS,
        private readonly int $trivialTurnSeconds = HookStateStore::TRIVIAL_TURN_SECONDS,
        private readonly bool $sleepOnFlush = true,
    ) {
        $this->spawner = $spawner;
    }

    public static function createDefault(?string $home = null): self
    {
        $config = StateConfig::fromEnvironment($home);

        return new self(
            EventEmitter::createDefault($home),
            HookStateStore::defaultPath($config),
        );
    }

    /**
     * @param array<string, mixed> $payload Hook stdin JSON (cwd, session_id, tool_name, …)
     * @param array{
     *   cwd?: string,
     *   claim?: bool,
     *   modified?: bool,
     *   force?: bool,
     *   source?: string,
     *   delay?: int,
     *   session?: string,
     * } $options
     */
    public function handle(string $event, array $payload = [], array $options = []): EmitResult
    {
        if ($this->hooksDisabled()) {
            return EmitResult::skipped('NGRAMX_LINEAR_HOOKS disabled');
        }

        $event = $this->normalizeEvent($event);
        $cwd = $this->resolveCwd($payload, $options);
        $mode = WorktreeMode::readWalkingUp($cwd);
        $issueKey = $this->ticketResolver->fromCwd($cwd);

        $source = is_string($options['source'] ?? null) && $options['source'] !== ''
            ? (string) $options['source']
            : 'ngramx-hook';
        $claim = (bool) ($options['claim'] ?? false);
        $force = (bool) ($options['force'] ?? false);
        $modified = (bool) ($options['modified'] ?? false) || $this->payloadLooksModifying($payload);

        // flush-stop must work after a branch switch (e.g. back to main) using
        // the session key + stored issueKey from Stop — do not require cwd resolve.
        if ($event === 'flush-stop') {
            $sessionKey = $this->sessionKey($payload, $options, $issueKey ?? 'unknown');
            if ($sessionKey === 'issue:UNKNOWN' && !isset($options['session'])) {
                return EmitResult::skipped('flush-stop requires --session when cwd has no ticket');
            }

            return $this->onFlushStop($issueKey, $sessionKey, $mode, $source, $claim, $force, $options);
        }

        if ($issueKey === null) {
            return EmitResult::skipped('no ticket key resolved from branch/cwd');
        }

        $sessionKey = $this->sessionKey($payload, $options, $issueKey);

        return match ($event) {
            'session-start' => $this->onSessionStart($issueKey, $sessionKey, $mode, $source, $claim, $force),
            'prompt' => $this->onPrompt($issueKey, $sessionKey, $mode, $source, $claim, $force),
            'tool' => $this->onTool($issueKey, $sessionKey, $mode, $source, $modified, $claim, $force),
            'notification' => $this->onNotification($issueKey, $sessionKey, $mode, $source, $claim, $force),
            'stop' => $this->onStop($issueKey, $sessionKey, $cwd, $mode, $source, $claim, $force),
            'work-started' => $this->onWorkStarted($issueKey, $cwd, $mode, $source, $force),
            default => EmitResult::failed("unsupported hook event: {$event}"),
        };
    }

    private function onSessionStart(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
    ): EmitResult {
        $existing = $this->store->session($sessionKey);
        // Resume/compact reuses the session id — do not wipe an active lease.
        if (($existing['leaseActive'] ?? false) === true) {
            $patch = [
                'mode' => $mode ?? ($existing['mode'] ?? null),
            ];
            // Preserve the Stop-captured ticket while a debounced finish is pending.
            if (($existing['pendingStopAt'] ?? null) === null) {
                $patch['issueKey'] = $issueKey;
            }
            $this->store->mergeSession($sessionKey, $patch);

            return EmitResult::skipped('session already active; preserving lease');
        }

        if ($mode === WorktreeMode::REVIEW && !$claim && !$force) {
            $this->store->mergeSession($sessionKey, [
                'issueKey' => $issueKey,
                'startedAt' => $this->now(),
                'mode' => $mode,
                'modified' => false,
                'leaseActive' => false,
                'pendingStopAt' => null,
            ]);

            return EmitResult::skipped('review mode: session-start is silent');
        }

        $this->store->mergeSession($sessionKey, [
            'issueKey' => $issueKey,
            'startedAt' => $this->now(),
            'mode' => $mode,
            'modified' => false,
            'leaseActive' => false,
            'pendingStopAt' => null,
            'runId' => $this->runId($sessionKey),
        ]);

        // Defer agent.started until meaningful activity (tool/prompt duration).
        return EmitResult::skipped('session recorded; waiting for activity');
    }

    private function onPrompt(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
    ): EmitResult {
        $this->cancelPendingStop($sessionKey);
        $session = $this->ensureSession($sessionKey, $issueKey, $mode);

        if (($session['leaseActive'] ?? false) === true) {
            return $this->heartbeat(
                $issueKey,
                $sessionKey,
                $mode,
                $source,
                $this->forceForActiveReviewLease($mode, $session, $force),
            );
        }

        if ($mode === WorktreeMode::REVIEW) {
            // Explicit re-prompt in a review checkout claims the ticket (Rob).
            return $this->acquireLease($issueKey, $sessionKey, $mode, $source, claim: true, force: $force);
        }

        // Agent leases require an explicit author marker. Null mode covers
        // in-place `ngramx review` (no durable marker) and unmarked checkouts.
        if ($mode !== WorktreeMode::AUTHOR && !$force) {
            return EmitResult::skipped('agent hooks require author worktree-mode (or review re-prompt)');
        }

        return $this->acquireLease($issueKey, $sessionKey, $mode, $source, claim: $claim, force: $force);
    }

    private function onTool(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $modified,
        bool $claim,
        bool $force,
    ): EmitResult {
        $session = $this->ensureSession($sessionKey, $issueKey, $mode);
        $leaseActive = ($session['leaseActive'] ?? false) === true;

        // Review / unmarked stay silent until an author marker or review claim.
        if ($mode !== WorktreeMode::AUTHOR && !$claim && !$force && !$leaseActive) {
            return EmitResult::skipped(
                $mode === WorktreeMode::REVIEW
                    ? 'review mode: tool activity is silent without --claim'
                    : 'agent hooks require author worktree-mode (or review re-prompt)'
            );
        }

        $this->cancelPendingStop($sessionKey);

        if ($modified) {
            $session = $this->store->mergeSession($sessionKey, ['modified' => true]);
        }

        if ($leaseActive) {
            return $this->heartbeat(
                $issueKey,
                $sessionKey,
                $mode,
                $source,
                $this->forceForActiveReviewLease($mode, $session, $force),
            );
        }

        if ($modified || $this->sessionDurationSeconds($session) >= $this->trivialTurnSeconds) {
            return $this->acquireLease($issueKey, $sessionKey, $mode, $source, claim: $claim, force: $force);
        }

        return EmitResult::skipped('trivial read-only tool activity; no lease yet');
    }

    private function onNotification(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
    ): EmitResult {
        $session = $this->ensureSession($sessionKey, $issueKey, $mode);
        if (($session['leaseActive'] ?? false) !== true) {
            if ($mode === WorktreeMode::REVIEW && !$claim && !$force) {
                return EmitResult::skipped('review mode: notification is silent');
            }

            return EmitResult::skipped('no active lease for notification');
        }

        $runId = (string) ($session['runId'] ?? $this->runId($sessionKey));

        return $this->emitter->emit('agent.needs_input', $issueKey, [
            'source' => $source,
            'runId' => $runId,
        ], [
            'mode' => $mode,
            'claim' => $claim,
            'force' => $this->forceForActiveReviewLease($mode, $session, $force),
        ]);
    }

    private function onStop(
        string $issueKey,
        string $sessionKey,
        string $cwd,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
    ): EmitResult {
        $session = $this->ensureSession($sessionKey, $issueKey, $mode);
        $leaseActive = ($session['leaseActive'] ?? false) === true;
        $modified = ($session['modified'] ?? false) === true;
        $duration = $this->sessionDurationSeconds($session);

        if ($mode !== WorktreeMode::AUTHOR && !$claim && !$force && !$leaseActive) {
            return EmitResult::skipped(
                $mode === WorktreeMode::REVIEW
                    ? 'review mode: stop is silent'
                    : 'agent hooks require author worktree-mode (or review re-prompt)'
            );
        }

        if (!$leaseActive && !$modified && $duration < $this->trivialTurnSeconds) {
            return EmitResult::skipped('trivial turn; no lease to release');
        }

        $this->store->mergeSession($sessionKey, [
            'issueKey' => $issueKey,
            'pendingStopAt' => $this->now(),
            'pendingStopSource' => $source,
            'claimedReview' => $mode === WorktreeMode::REVIEW || ($session['claimedReview'] ?? false),
        ]);

        $this->spawnFlushStop($cwd, $sessionKey);

        return EmitResult::ok(sprintf(
            'Stop debounced for %ds (session %s)',
            $this->stopGraceSeconds,
            $sessionKey,
        ));
    }

    /**
     * @param array{delay?: int} $options
     */
    private function onFlushStop(
        ?string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
        array $options,
    ): EmitResult {
        $delay = isset($options['delay']) ? max(0, (int) $options['delay']) : $this->stopGraceSeconds;
        if ($this->sleepOnFlush && $delay > 0) {
            sleep($delay);
        }

        $session = $this->store->session($sessionKey);
        $pending = $session['pendingStopAt'] ?? null;
        if (!is_string($pending) || $pending === '') {
            return EmitResult::skipped('pending stop cancelled or already flushed');
        }

        $pendingTs = strtotime($pending);
        if ($pendingTs === false) {
            return EmitResult::skipped('invalid pendingStopAt');
        }

        $elapsed = $this->nowTs() - $pendingTs;
        if ($elapsed < $this->stopGraceSeconds) {
            return EmitResult::skipped(sprintf(
                'stop grace not elapsed (%ds < %ds)',
                $elapsed,
                $this->stopGraceSeconds,
            ));
        }

        if (($session['leaseActive'] ?? false) !== true) {
            $this->store->mergeSession($sessionKey, ['pendingStopAt' => null]);

            return EmitResult::skipped('no active lease to finish');
        }

        // Prefer the issue key captured when Stop fired (branch may have changed).
        $finishKey = is_string($session['issueKey'] ?? null) && $session['issueKey'] !== ''
            ? (string) $session['issueKey']
            : $issueKey;
        if ($finishKey === null || $finishKey === '') {
            return EmitResult::skipped('no issue key stored for pending stop');
        }

        $runId = (string) ($session['runId'] ?? $this->runId($sessionKey));
        $emitSource = is_string($session['pendingStopSource'] ?? null)
            ? (string) $session['pendingStopSource']
            : $source;

        // Claim the pending stop under lock so a concurrent prompt/tool that
        // cancelled/resumed wins. leaseActive stays true until after emit.
        $claimed = $this->store->claimPendingStop($sessionKey, $pending);
        if ($claimed === null) {
            return EmitResult::skipped('pending stop cancelled or already flushed');
        }

        $result = $this->emitter->emit('agent.finished', $finishKey, [
            'source' => $emitSource,
            'runId' => $runId,
        ], [
            'mode' => $mode,
            'claim' => $claim,
            'force' => $this->forceForActiveReviewLease($mode, $claimed, $force),
        ]);

        $this->store->mergeSession($sessionKey, ['leaseActive' => false]);

        return $result;
    }

    private function onWorkStarted(
        string $issueKey,
        string $cwd,
        ?string $mode,
        string $source,
        bool $force,
    ): EmitResult {
        if ($mode === WorktreeMode::REVIEW && !$force) {
            return EmitResult::skipped('review mode blocks work.started');
        }

        $branch = $this->git->getCurrentBranch($cwd) ?? 'unknown';
        if ($this->store->hasAnnouncedWork($issueKey, $branch)) {
            return EmitResult::skipped(sprintf('work.started already announced for %s on %s', $issueKey, $branch));
        }

        $result = $this->emitter->emit('work.started', $issueKey, [
            'source' => $source,
            'branch' => $branch,
        ], [
            'mode' => $mode,
            'force' => $force,
            'eventId' => EventEmitter::workStartedEventId($issueKey),
        ]);

        // Only cache when delivered or spooled. Soft-skip (no token) must not
        // permanently suppress later emits once a token appears.
        if (in_array($result->status, ['ok', 'spooled'], true)) {
            $this->store->markWorkAnnounced($issueKey, $branch);
        }

        return $result;
    }

    private function acquireLease(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $claim,
        bool $force,
    ): EmitResult {
        $session = $this->ensureSession($sessionKey, $issueKey, $mode);
        $runId = (string) ($session['runId'] ?? $this->runId($sessionKey));

        $result = $this->emitter->emit('agent.started', $issueKey, [
            'source' => $source,
            'runId' => $runId,
            'ttlSeconds' => 900,
        ], [
            'mode' => $mode,
            'claim' => $claim,
            'force' => $force,
        ]);

        // Treat soft-skip (no token) as a local lease so Stop debounce still works offline.
        $activate = in_array($result->status, ['ok', 'spooled'], true)
            || ($result->status === 'skipped' && str_contains($result->message, 'unset'));

        if ($activate) {
            $this->store->mergeSession($sessionKey, [
                'leaseActive' => true,
                'runId' => $runId,
                'pendingStopAt' => null,
                'claimedReview' => $mode === WorktreeMode::REVIEW || $claim,
            ]);
        }

        return $result;
    }

    /**
     * EventEmitter only allows `claim` on agent.started in review mode. Once a
     * review checkout has claimed a lease, later heartbeat/finished need force.
     *
     * @param array<string, mixed> $session
     */
    private function forceForActiveReviewLease(?string $mode, array $session, bool $force): bool
    {
        if ($force) {
            return true;
        }

        return $mode === WorktreeMode::REVIEW
            && (($session['leaseActive'] ?? false) === true || ($session['claimedReview'] ?? false) === true);
    }

    private function heartbeat(
        string $issueKey,
        string $sessionKey,
        ?string $mode,
        string $source,
        bool $force,
    ): EmitResult {
        $session = $this->store->session($sessionKey);
        $runId = (string) ($session['runId'] ?? $this->runId($sessionKey));

        return $this->emitter->emit('agent.heartbeat', $issueKey, [
            'source' => $source,
            'runId' => $runId,
            'ttlSeconds' => 900,
        ], [
            'mode' => $mode,
            'force' => $force,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function ensureSession(string $sessionKey, string $issueKey, ?string $mode): array
    {
        $session = $this->store->session($sessionKey);
        if ($session === []) {
            return $this->store->mergeSession($sessionKey, [
                'issueKey' => $issueKey,
                'startedAt' => $this->now(),
                'mode' => $mode,
                'modified' => false,
                'leaseActive' => false,
                'runId' => $this->runId($sessionKey),
            ]);
        }

        return $session;
    }

    private function cancelPendingStop(string $sessionKey): void
    {
        $session = $this->store->session($sessionKey);
        if (($session['pendingStopAt'] ?? null) !== null) {
            $this->store->mergeSession($sessionKey, ['pendingStopAt' => null]);
        }
    }

    /**
     * @param array<string, mixed> $session
     */
    private function sessionDurationSeconds(array $session): int
    {
        $started = $session['startedAt'] ?? null;
        if (!is_string($started) || $started === '') {
            return 0;
        }

        $ts = strtotime($started);

        return $ts === false ? 0 : max(0, $this->nowTs() - $ts);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $options
     */
    private function resolveCwd(array $payload, array $options): string
    {
        foreach (['cwd', 'workspace_roots'] as $key) {
            if ($key === 'cwd' && isset($options['cwd']) && is_string($options['cwd']) && trim($options['cwd']) !== '') {
                return trim($options['cwd']);
            }
            if ($key === 'cwd' && isset($payload['cwd']) && is_string($payload['cwd']) && trim($payload['cwd']) !== '') {
                return trim($payload['cwd']);
            }
        }

        if (isset($payload['workspace_roots']) && is_array($payload['workspace_roots'])) {
            $first = $payload['workspace_roots'][0] ?? null;
            if (is_string($first) && $first !== '') {
                return $first;
            }
        }

        return getcwd() ?: '.';
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $options
     */
    private function sessionKey(array $payload, array $options, string $issueKey): string
    {
        if (isset($options['session']) && is_string($options['session']) && $options['session'] !== '') {
            return $options['session'];
        }

        foreach (['session_id', 'sessionId', 'conversation_id'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return $payload[$key];
            }
        }

        return 'issue:' . strtoupper($issueKey);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function payloadLooksModifying(array $payload): bool
    {
        $tool = $payload['tool_name'] ?? $payload['toolName'] ?? $payload['tool'] ?? null;
        if (is_string($tool) && in_array($tool, self::MODIFYING_TOOLS, true)) {
            return true;
        }

        if (($payload['modified'] ?? false) === true) {
            return true;
        }

        return false;
    }

    private function normalizeEvent(string $event): string
    {
        $event = trim($event);
        $map = [
            'SessionStart' => 'session-start',
            'sessionStart' => 'session-start',
            'session_start' => 'session-start',
            'session-start' => 'session-start',
            'UserPromptSubmit' => 'prompt',
            'beforeSubmitPrompt' => 'prompt',
            'prompt' => 'prompt',
            'PostToolUse' => 'tool',
            'postToolUse' => 'tool',
            'afterFileEdit' => 'tool',
            'PreToolUse' => 'tool',
            'tool' => 'tool',
            'Notification' => 'notification',
            'notification' => 'notification',
            'Stop' => 'stop',
            'stop' => 'stop',
            'sessionEnd' => 'stop',
            'flush-stop' => 'flush-stop',
            'flush_stop' => 'flush-stop',
            'work-started' => 'work-started',
            'work.started' => 'work-started',
            'work_started' => 'work-started',
        ];

        return $map[$event] ?? strtolower($event);
    }

    private function runId(string $sessionKey): string
    {
        return 'ngramx-hook-' . substr(hash('sha256', $sessionKey), 0, 16);
    }

    private function spawnFlushStop(string $cwd, string $sessionKey): void
    {
        $spawner = $this->spawner;
        if ($spawner !== null) {
            $spawner($cwd, $sessionKey, $this->stopGraceSeconds);

            return;
        }

        $command = sprintf(
            'ngramx linear hook flush-stop --cwd %s --session %s --delay %d',
            escapeshellarg($cwd),
            escapeshellarg($sessionKey),
            $this->stopGraceSeconds,
        );

        if (PHP_OS_FAMILY === 'Windows') {
            // Detach so the IDE hook returns immediately.
            $handle = popen('start /B "" cmd /C ' . escapeshellarg($command), 'r');
            if (is_resource($handle)) {
                pclose($handle);
            }

            return;
        }

        exec($command . ' > /dev/null 2>&1 &');
    }

    private function hooksDisabled(): bool
    {
        $value = getenv('NGRAMX_LINEAR_HOOKS');
        if (!is_string($value) || $value === '') {
            return false;
        }

        return in_array(strtolower($value), ['0', 'false', 'off', 'no'], true);
    }

    private function now(): string
    {
        return gmdate('c');
    }

    private function nowTs(): int
    {
        return time();
    }
}
