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

        $token = $this->config->token();
        if ($token === null || $token === '') {
            return EmitResult::skipped('NGRAMX_STATE_TOKEN unset; skipping state-machine emit');
        }

        $event = $this->buildEvent($eventType, $issueKey, $payload, $options);

        return $this->postOrSpool($event);
    }

    /**
     * Flush pending spool entries. Returns how many were delivered.
     */
    public function flushSpool(): int
    {
        $pending = $this->spool->all();
        if ($pending === []) {
            return 0;
        }

        $token = $this->config->token();
        if ($token === null || $token === '') {
            return 0;
        }

        $remaining = [];
        $delivered = 0;

        foreach ($pending as $event) {
            $result = $this->client->postEvent($event);
            if ($result['ok']) {
                $delivered++;
                continue;
            }

            // Keep for later — network / 5xx. Drop permanent 4xx (except 429).
            $status = $result['status'];
            if ($status >= 400 && $status < 500 && $status !== 429) {
                continue;
            }

            $remaining[] = $event;
        }

        $this->spool->replace($remaining);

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
