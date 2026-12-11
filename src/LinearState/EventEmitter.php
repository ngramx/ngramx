<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * High-level emit helper: mode gating, spool flush, soft-fail POST.
 */
final class EventEmitter
{
    /** @var list<string> */
    public const LOCAL_EVENT_TYPES = [
        'work.started',
        'work.review_opened',
        'agent.started',
        'agent.heartbeat',
        'agent.needs_input',
        'agent.finished',
        'human.input_provided',
    ];

    public function __construct(
        private readonly StateConfig $config,
        private readonly StateClient $client,
        private readonly EventSpool $spool,
    ) {
    }

    public static function createDefault(?string $home = null): self
    {
        $config = StateConfig::fromEnvironment($home);
        $client = new StateClient($config);
        $spool = EventSpool::defaultPath($config);

        return new self($config, $client, $spool);
    }

    public function config(): StateConfig
    {
        return $this->config;
    }

    public function spool(): EventSpool
    {
        return $this->spool;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array{
     *   mode?: ?string,
     *   claim?: bool,
     *   force?: bool,
     *   eventId?: ?string,
     *   workspaceId?: ?string,
     *   occurredAt?: ?string,
     *   skipFlush?: bool,
     * } $options
     */
    public function emit(
        string $eventType,
        string $issueKey,
        array $payload = [],
        array $options = [],
    ): EmitResult {
        $eventType = trim($eventType);
        $issueKey = strtoupper(trim($issueKey));

        if ($eventType === '' || $issueKey === '') {
            return EmitResult::failed('eventType and issueKey are required');
        }

        if (!in_array($eventType, self::LOCAL_EVENT_TYPES, true)) {
            return EmitResult::failed("unsupported eventType: {$eventType}");
        }

        $mode = isset($options['mode']) ? WorktreeMode::normalize((string) $options['mode']) : null;
        $claim = (bool) ($options['claim'] ?? false);
        $force = (bool) ($options['force'] ?? false);

        $gate = $this->modeAllows($eventType, $mode, $claim, $force);
        if ($gate !== null) {
            return EmitResult::blocked($gate);
        }

        if (!($options['skipFlush'] ?? false)) {
            $this->flushSpool();
        }

        $event = $this->buildEvent($eventType, $issueKey, $payload, $options);
        $token = $this->config->resolveToken();

        if ($token->status === TokenResolution::UNSET) {
            return EmitResult::skipped('NGRAMX_STATE_TOKEN unset; skipping state-machine emit');
        }

        if ($token->status === TokenResolution::FAILED) {
            if ($this->spool->enqueue($event)) {
                return EmitResult::spooled(sprintf(
                    'Queued %s for %s (token resolve failed; will flush when available)',
                    $eventType,
                    $issueKey,
                ));
            }

            return EmitResult::failed('token resolve failed and spool write failed');
        }

        return $this->postOrSpool($event);
    }

    /**
     * Flush pending spool entries. Returns how many were delivered.
     *
     * Drains under lock, POSTs outside the lock, then re-enqueues failures so a
     * concurrent emit cannot erase newly queued rows.
     */
    public function flushSpool(): int
    {
        $token = $this->config->resolveToken();
        if (!$token->isOk()) {
            return 0;
        }

        $pending = $this->spool->drain();
        if ($pending === []) {
            return 0;
        }

        $delivered = 0;

        foreach ($pending as $event) {
            $result = $this->client->postEvent($event);
            if ($result['ok']) {
                $delivered++;
                continue;
            }

            if ($this->shouldDropFromSpool($result['status'])) {
                continue;
            }

            $this->spool->enqueue($event);
        }

        return $delivered;
    }

    /**
     * Stable event id for local work announcements (server dedupes).
     */
    public static function workStartedEventId(string $issueKey): string
    {
        return 'ngramx:work.started:' . strtoupper($issueKey);
    }

    /**
     * Drop only permanent client errors. Keep auth / timeout / rate-limit rows
     * so a recovered token or network can flush them later.
     */
    public static function shouldDropFromSpool(int $status): bool
    {
        if ($status <= 0 || $status >= 500) {
            return false;
        }

        if (in_array($status, [401, 403, 408, 429], true)) {
            return false;
        }

        return $status >= 400;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function buildEvent(string $eventType, string $issueKey, array $payload, array $options): array
    {
        $eventId = isset($options['eventId']) && is_string($options['eventId']) && $options['eventId'] !== ''
            ? $options['eventId']
            : $this->defaultEventId($eventType, $issueKey);

        $occurredAt = isset($options['occurredAt']) && is_string($options['occurredAt']) && $options['occurredAt'] !== ''
            ? $options['occurredAt']
            : gmdate('Y-m-d\TH:i:s\Z');

        $event = [
            'eventId' => $eventId,
            'eventType' => $eventType,
            'issueKey' => $issueKey,
            'occurredAt' => $occurredAt,
            'payload' => $payload,
        ];

        $workspaceId = isset($options['workspaceId']) && is_string($options['workspaceId']) && $options['workspaceId'] !== ''
            ? $options['workspaceId']
            : $this->config->workspaceId();

        if ($workspaceId !== null && $workspaceId !== '') {
            $event['workspaceId'] = $workspaceId;
        }

        return $event;
    }

    private function defaultEventId(string $eventType, string $issueKey): string
    {
        if ($eventType === 'work.started') {
            return self::workStartedEventId($issueKey);
        }

        return sprintf(
            'ngramx:%s:%s:%s',
            $eventType,
            strtoupper($issueKey),
            bin2hex(random_bytes(8)),
        );
    }

    /**
     * @param array<string, mixed> $event
     */
    private function postOrSpool(array $event): EmitResult
    {
        $result = $this->client->postEvent($event);

        if ($result['ok']) {
            $duplicate = is_array($result['body']) && ($result['body']['duplicate'] ?? false) === true;

            return EmitResult::ok(
                sprintf('Emitted %s for %s', $event['eventType'], $event['issueKey']),
                $result['status'],
                $duplicate,
            );
        }

        if ($this->spool->enqueue($event)) {
            return EmitResult::spooled(sprintf(
                'Queued %s for %s (will flush on next emit): %s',
                $event['eventType'],
                $event['issueKey'],
                $result['error'] ?? 'request failed',
            ));
        }

        return EmitResult::failed($result['error'] ?? 'emit failed', $result['status'] ?: null);
    }

    private function modeAllows(string $eventType, ?string $mode, bool $claim, bool $force): ?string
    {
        if ($force || $mode === null || $mode === WorktreeMode::AUTHOR) {
            return null;
        }

        // review mode
        if ($eventType === 'work.started') {
            return 'review mode blocks work.started (use ngramx worktree, or --force)';
        }

        if (str_starts_with($eventType, 'agent.')) {
            if ($claim && $eventType === 'agent.started') {
                return null;
            }

            return 'review mode blocks agent.* emits (pass --claim for agent.started, or --force)';
        }

        return null;
    }
}
