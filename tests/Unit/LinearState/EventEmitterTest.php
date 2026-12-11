<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Ngramx\LinearState\EventEmitter;
use Ngramx\LinearState\EventSpool;
use Ngramx\LinearState\StateClient;
use Ngramx\LinearState\StateConfig;
use Ngramx\LinearState\WorktreeMode;
use PHPUnit\Framework\TestCase;

class EventEmitterTest extends TestCase
{
    private string $home;

    protected function setUp(): void
    {
        $this->home = sys_get_temp_dir() . '/ngramx-emitter-' . uniqid('', true);
        mkdir($this->home . '/.cache/ngramx', 0755, true);
        mkdir($this->home . '/.config/ngramx', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->home);
    }

    public function test_review_mode_blocks_work_started(): void
    {
        $emitter = $this->emitterWithResponses([]);

        $result = $emitter->emit('work.started', 'GIG-5132', [], [
            'mode' => WorktreeMode::REVIEW,
        ]);

        $this->assertSame('blocked', $result->status);
        $this->assertStringContainsString('review mode', $result->message);
    }

    public function test_review_mode_allows_agent_started_with_claim(): void
    {
        $emitter = $this->emitterWithResponses([
            new Response(200, [], (string) json_encode(['ok' => true, 'duplicate' => false])),
        ]);

        $result = $emitter->emit('agent.started', 'GIG-5132', [
            'runId' => 'claim-1',
            'source' => 'test',
            'ttlSeconds' => 900,
        ], [
            'mode' => WorktreeMode::REVIEW,
            'claim' => true,
        ]);

        $this->assertSame('ok', $result->status);
    }

    public function test_author_mode_emits_work_started(): void
    {
        $emitter = $this->emitterWithResponses([
            new Response(200, [], (string) json_encode(['ok' => true, 'duplicate' => false])),
        ]);

        $result = $emitter->emit('work.started', 'gig-5132', [], [
            'mode' => WorktreeMode::AUTHOR,
        ]);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('GIG-5132', $result->message);
    }

    public function test_missing_token_soft_skips(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: '',
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $emitter = new EventEmitter($config, new StateClient($config), $spool);

        $result = $emitter->emit('work.started', 'GIG-1', [], [
            'mode' => WorktreeMode::AUTHOR,
        ]);

        $this->assertSame('skipped', $result->status);
    }

    public function test_failed_post_spools_and_flush_delivers(): void
    {
        $mock = new MockHandler([
            new Response(503, [], '{"error":"unavailable"}'),
            new Response(200, [], (string) json_encode(['ok' => true])),
            new Response(200, [], (string) json_encode(['ok' => true])),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'test-token',
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $emitter = new EventEmitter($config, new StateClient($config, $client), $spool);

        $first = $emitter->emit('work.started', 'GIG-9', [], [
            'mode' => WorktreeMode::AUTHOR,
            'eventId' => 'ngramx:work.started:GIG-9',
        ]);
        $this->assertSame('spooled', $first->status);
        $this->assertCount(1, $spool->all());

        // Next emit flushes the spool then posts the new event.
        $second = $emitter->emit('work.started', 'GIG-10', [], [
            'mode' => WorktreeMode::AUTHOR,
            'eventId' => 'ngramx:work.started:GIG-10',
        ]);
        $this->assertSame('ok', $second->status);
        $this->assertSame([], $spool->all());
    }

    public function test_spool_enqueue_dedupes_on_retry_storm(): void
    {
        $mock = new MockHandler([
            new Response(500, [], 'err'),
            new Response(500, [], 'err'),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'test-token',
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $emitter = new EventEmitter($config, new StateClient($config, $client), $spool);

        $opts = [
            'mode' => WorktreeMode::AUTHOR,
            'eventId' => 'ngramx:work.started:GIG-7',
            'skipFlush' => true,
        ];
        $emitter->emit('work.started', 'GIG-7', [], $opts);
        $emitter->emit('work.started', 'GIG-7', [], $opts);

        $this->assertCount(1, $spool->all());
    }

    public function test_auth_errors_keep_spooled_events(): void
    {
        $mock = new MockHandler([
            new Response(401, [], '{"error":"unauthorized"}'),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'test-token',
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $spool->enqueue([
            'eventId' => 'ngramx:work.started:GIG-8',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-8',
            'occurredAt' => '2026-12-11T00:00:00Z',
            'payload' => [],
        ]);
        $emitter = new EventEmitter($config, new StateClient($config, $client), $spool);

        $this->assertSame(0, $emitter->flushSpool());
        $this->assertCount(1, $spool->all());
        $this->assertFalse(EventEmitter::shouldDropFromSpool(401));
        $this->assertTrue(EventEmitter::shouldDropFromSpool(400));
    }

    public function test_failed_op_token_spools_instead_of_skipping(): void
    {
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'op://Vault/item/field',
            opReader: static function (): string {
                throw new \RuntimeException('op unavailable for test');
            },
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $emitter = new EventEmitter($config, new StateClient($config), $spool);

        $result = $emitter->emit('work.started', 'GIG-11', [], [
            'mode' => WorktreeMode::AUTHOR,
            'eventId' => 'ngramx:work.started:GIG-11',
        ]);

        $this->assertSame('spooled', $result->status);
        $this->assertCount(1, $spool->all());
    }

    /**
     * @param list<Response> $responses
     */
    private function emitterWithResponses(array $responses): EventEmitter
    {
        $mock = new MockHandler($responses);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $config = new StateConfig(
            homeDirectory: $this->home,
            envToken: 'test-token',
        );
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');

        return new EventEmitter($config, new StateClient($config, $client), $spool);
    }

    private function removeDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $child = $path . '/' . $entry;
            is_dir($child) ? $this->removeDirectory($child) : @unlink($child);
        }

        @rmdir($path);
    }
}
