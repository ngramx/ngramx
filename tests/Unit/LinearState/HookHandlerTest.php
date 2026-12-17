<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\LinearState;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Ngramx\Git\GitRepositoryService;
use Ngramx\LinearState\EventEmitter;
use Ngramx\LinearState\EventSpool;
use Ngramx\LinearState\HookHandler;
use Ngramx\LinearState\HookStateStore;
use Ngramx\LinearState\StateClient;
use Ngramx\LinearState\StateConfig;
use Ngramx\LinearState\TicketKeyResolver;
use Ngramx\LinearState\WorktreeMode;
use PHPUnit\Framework\TestCase;

class HookHandlerTest extends TestCase
{
    private string $home;

    private string $cwd;

    /** @var list<array{0: string, 1: string, 2: int}> */
    private array $spawnCalls = [];

    protected function setUp(): void
    {
        $this->home = sys_get_temp_dir() . '/ngramx-hook-handler-' . uniqid('', true);
        $this->cwd = $this->home . '/gig-5133-repo';
        mkdir($this->cwd . '/.ngramx', 0755, true);
        mkdir($this->home . '/.cache/ngramx', 0755, true);
        $this->spawnCalls = [];
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->home);
    }

    public function test_review_mode_session_start_is_silent(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $result = $handler->handle('session-start', ['cwd' => $this->cwd, 'session_id' => 's1']);

        $this->assertSame('skipped', $result->status);
        $this->assertStringContainsString('review mode', $result->message);
    }

    public function test_review_mode_prompt_claims_with_agent_started(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $result = $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-review']);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('agent.started', $result->message);
    }

    public function test_review_claim_allows_heartbeat_and_finished(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $store = new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $handler = $this->handler(
            [
                new Response(200, [], '{"ok":true}'),
                new Response(200, [], '{"ok":true}'),
                new Response(200, [], '{"ok":true}'),
            ],
            branch: 'gig-5133-hooks',
            store: $store,
            stopGrace: 0,
        );

        $this->assertSame('ok', $handler->handle('prompt', [
            'cwd' => $this->cwd,
            'session_id' => 's-review-life',
        ])->status);

        $heartbeat = $handler->handle('tool', [
            'cwd' => $this->cwd,
            'session_id' => 's-review-life',
            'tool_name' => 'Edit',
        ], ['modified' => true]);
        $this->assertSame('ok', $heartbeat->status);
        $this->assertStringContainsString('agent.heartbeat', $heartbeat->message);

        $handler->handle('stop', ['cwd' => $this->cwd, 'session_id' => 's-review-life']);
        $store->mergeSession('s-review-life', ['pendingStopAt' => gmdate('c', time() - 120)]);
        $finished = $handler->handle('flush-stop', [
            'cwd' => $this->cwd,
        ], ['session' => 's-review-life', 'delay' => 0]);

        $this->assertSame('ok', $finished->status);
        $this->assertStringContainsString('agent.finished', $finished->message);
    }

    public function test_author_prompt_acquires_lease(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $result = $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-author']);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('agent.started', $result->message);
    }

    public function test_null_mode_prompt_is_silent_like_in_place_review(): void
    {
        // No worktree-mode marker (in-place ngramx review).
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $result = $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-null']);

        $this->assertSame('skipped', $result->status);
        $this->assertStringContainsString('author worktree-mode', $result->message);
    }

    public function test_session_start_preserves_active_lease(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $store = new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $handler = $this->handler(
            [new Response(200, [], '{"ok":true}')],
            branch: 'gig-5133-hooks',
            store: $store,
        );

        $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-resume']);
        $result = $handler->handle('session-start', ['cwd' => $this->cwd, 'session_id' => 's-resume']);

        $this->assertSame('skipped', $result->status);
        $this->assertStringContainsString('preserving lease', $result->message);
        $this->assertTrue(($store->session('s-resume')['leaseActive'] ?? false) === true);
    }

    public function test_flush_stop_works_after_branch_loses_ticket(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $store = new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $handler = $this->handler(
            [
                new Response(200, [], '{"ok":true}'),
                new Response(200, [], '{"ok":true}'),
            ],
            branch: 'gig-5133-hooks',
            store: $store,
            stopGrace: 0,
        );

        $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-branch']);
        $handler->handle('stop', ['cwd' => $this->cwd, 'session_id' => 's-branch']);
        $store->mergeSession('s-branch', ['pendingStopAt' => gmdate('c', time() - 120)]);

        // Simulate checkout moved to a non-ticket branch: resolver returns null.
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('main');
        $config = new StateConfig(homeDirectory: $this->home, envToken: 'test-token');
        $client = new StateClient($config, new Client([
            'handler' => HandlerStack::create(new MockHandler([new Response(200, [], '{"ok":true}')])),
            'http_errors' => false,
        ]));
        $emitter = new EventEmitter($config, $client, new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl'));
        $flushHandler = new HookHandler(
            $emitter,
            $store,
            new TicketKeyResolver($git),
            $git,
            spawner: static function (): void {
            },
            stopGraceSeconds: 0,
            sleepOnFlush: false,
        );

        $result = $flushHandler->handle('flush-stop', [
            'cwd' => $this->cwd,
        ], [
            'session' => 's-branch',
            'delay' => 0,
        ]);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('agent.finished', $result->message);
        $this->assertSame('GIG-5133', $store->session('s-branch')['issueKey'] ?? null);
        $this->assertFalse(($store->session('s-branch')['leaseActive'] ?? true) === true);
    }

    public function test_session_start_does_not_overwrite_pending_stop_ticket(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $store = new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $handler = $this->handler(
            [new Response(200, [], '{"ok":true}')],
            branch: 'gig-5133-hooks',
            store: $store,
        );

        $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-pend']);
        $store->mergeSession('s-pend', [
            'pendingStopAt' => gmdate('c'),
            'issueKey' => 'GIG-5133',
        ]);

        $handler->handle('session-start', ['cwd' => $this->cwd, 'session_id' => 's-pend']);

        $this->assertSame('GIG-5133', $store->session('s-pend')['issueKey'] ?? null);
    }

    public function test_stop_debounces_and_spawns_flush(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $handler = $this->handler(
            [new Response(200, [], '{"ok":true}'), new Response(200, [], '{"ok":true}')],
            branch: 'gig-5133-hooks',
        );

        $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-stop']);
        $result = $handler->handle('stop', ['cwd' => $this->cwd, 'session_id' => 's-stop']);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('debounced', $result->message);
        $this->assertCount(1, $this->spawnCalls);
        $this->assertSame('s-stop', $this->spawnCalls[0][1]);
    }

    public function test_flush_stop_emits_finished_after_grace(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $store = new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $handler = $this->handler(
            [new Response(200, [], '{"ok":true}'), new Response(200, [], '{"ok":true}')],
            branch: 'gig-5133-hooks',
            store: $store,
            stopGrace: 0,
        );

        $handler->handle('prompt', ['cwd' => $this->cwd, 'session_id' => 's-flush']);
        $handler->handle('stop', ['cwd' => $this->cwd, 'session_id' => 's-flush']);

        // Backdate pending stop so grace has elapsed without sleeping.
        $store->mergeSession('s-flush', ['pendingStopAt' => gmdate('c', time() - 120)]);

        $result = $handler->handle('flush-stop', [
            'cwd' => $this->cwd,
            'session_id' => 's-flush',
        ], [
            'session' => 's-flush',
            'delay' => 0,
        ]);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('agent.finished', $result->message);
    }

    public function test_work_started_once_per_branch(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $handler = $this->handler(
            [new Response(200, [], '{"ok":true}'), new Response(200, [], '{"ok":true}')],
            branch: 'gig-5133-hooks',
        );

        $first = $handler->handle('work-started', ['cwd' => $this->cwd]);
        $second = $handler->handle('work-started', ['cwd' => $this->cwd]);

        $this->assertSame('ok', $first->status);
        $this->assertSame('skipped', $second->status);
        $this->assertStringContainsString('already announced', $second->message);
    }

    public function test_review_mode_blocks_work_started(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $result = $handler->handle('work-started', ['cwd' => $this->cwd]);

        $this->assertSame('skipped', $result->status);
        $this->assertStringContainsString('review mode', $result->message);
    }

    public function test_trivial_tool_without_modify_skips_lease(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $handler->handle('session-start', ['cwd' => $this->cwd, 'session_id' => 's-trivial']);
        $result = $handler->handle('tool', [
            'cwd' => $this->cwd,
            'session_id' => 's-trivial',
            'tool_name' => 'Read',
        ]);

        $this->assertSame('skipped', $result->status);
        $this->assertStringContainsString('trivial', $result->message);
    }

    public function test_modifying_tool_acquires_lease(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], branch: 'gig-5133-hooks');

        $handler->handle('session-start', ['cwd' => $this->cwd, 'session_id' => 's-mod']);
        $result = $handler->handle('tool', [
            'cwd' => $this->cwd,
            'session_id' => 's-mod',
            'tool_name' => 'Edit',
        ], ['modified' => true]);

        $this->assertSame('ok', $result->status);
        $this->assertStringContainsString('agent.started', $result->message);
    }

    /**
     * @param list<Response> $responses
     */
    private function handler(
        array $responses,
        string $branch,
        ?HookStateStore $store = null,
        int $stopGrace = 75,
    ): HookHandler {
        $store ??= new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $config = new StateConfig(homeDirectory: $this->home, envToken: 'test-token');
        $client = new StateClient($config, new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
            'http_errors' => false,
        ]));
        $spool = new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl');
        $emitter = new EventEmitter($config, $client, $spool);

        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn($branch);

        return new HookHandler(
            $emitter,
            $store,
            new TicketKeyResolver($git),
            $git,
            spawner: function (string $cwd, string $sessionKey, int $delay): void {
                $this->spawnCalls[] = [$cwd, $sessionKey, $delay];
            },
            stopGraceSeconds: $stopGrace,
            sleepOnFlush: false,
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
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
