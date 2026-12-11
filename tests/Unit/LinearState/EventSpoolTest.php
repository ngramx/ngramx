<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use Ngramx\LinearState\EventSpool;
use PHPUnit\Framework\TestCase;

class EventSpoolTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $dir = sys_get_temp_dir() . '/ngramx-spool-' . uniqid('', true);
        mkdir($dir, 0755, true);
        $this->path = $dir . '/linear-events.jsonl';
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            @unlink($this->path);
        }
        $dir = dirname($this->path);
        if (is_dir($dir)) {
            @rmdir($dir);
        }
    }

    public function test_enqueue_dedupes_by_event_id(): void
    {
        $spool = new EventSpool($this->path);
        $event = [
            'eventId' => 'ngramx:work.started:GIG-1',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-1',
            'occurredAt' => '2026-12-11T00:00:00Z',
            'payload' => [],
        ];

        $this->assertTrue($spool->enqueue($event));
        $this->assertTrue($spool->enqueue($event));
        $this->assertCount(1, $spool->all());
    }

    public function test_replace_rewrites_remaining_events(): void
    {
        $spool = new EventSpool($this->path);
        $spool->enqueue([
            'eventId' => 'a',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-1',
            'occurredAt' => '2026-12-11T00:00:00Z',
            'payload' => [],
        ]);
        $spool->enqueue([
            'eventId' => 'b',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-2',
            'occurredAt' => '2026-12-11T00:00:01Z',
            'payload' => [],
        ]);

        $this->assertTrue($spool->replace([[
            'eventId' => 'b',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-2',
            'occurredAt' => '2026-12-11T00:00:01Z',
            'payload' => [],
        ]]));

        $all = $spool->all();
        $this->assertCount(1, $all);
        $this->assertSame('b', $all[0]['eventId']);
    }

    public function test_replace_empty_deletes_file(): void
    {
        $spool = new EventSpool($this->path);
        $spool->enqueue([
            'eventId' => 'a',
            'eventType' => 'work.started',
            'issueKey' => 'GIG-1',
            'occurredAt' => '2026-12-11T00:00:00Z',
            'payload' => [],
        ]);

        $this->assertTrue($spool->replace([]));
        $this->assertFileDoesNotExist($this->path);
        $this->assertSame([], $spool->all());
    }
}
