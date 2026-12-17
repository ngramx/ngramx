<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Command\Linear;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Ngramx\Command\Linear\HookCommand;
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
use Symfony\Component\Console\Tester\CommandTester;

class HookCommandTest extends TestCase
{
    private string $home;

    private string $cwd;

    protected function setUp(): void
    {
        $this->home = sys_get_temp_dir() . '/ngramx-hook-cmd-' . uniqid('', true);
        $this->cwd = $this->home . '/gig-5133-repo';
        mkdir($this->cwd . '/.ngramx', 0755, true);
        mkdir($this->home . '/.cache/ngramx', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->home);
    }

    public function test_command_is_configured(): void
    {
        $command = new HookCommand();
        $this->assertSame('linear:hook', $command->getName());
        $this->assertTrue($command->getDefinition()->hasArgument('event'));
    }

    public function test_always_exits_zero_on_review_silence(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $handler = $this->handler([new Response(200, [], '{"ok":true}')]);
        $stdin = json_encode(['cwd' => $this->cwd, 'session_id' => 'cmd-1'], JSON_THROW_ON_ERROR);
        $tester = new CommandTester(new HookCommand($handler, $stdin));

        $code = $tester->execute(['event' => 'session-start']);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('review mode', $tester->getDisplay());
    }

    public function test_always_exits_zero_when_state_store_throws(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $blocker = $this->home . '/not-a-directory';
        file_put_contents($blocker, 'x');
        $store = new HookStateStore($blocker . '/hook-state.json');
        $handler = $this->handler([new Response(200, [], '{"ok":true}')], $store);
        $stdin = json_encode(['cwd' => $this->cwd, 'session_id' => 'cmd-throw'], JSON_THROW_ON_ERROR);
        $tester = new CommandTester(new HookCommand($handler, $stdin));

        $code = $tester->execute(['event' => 'prompt']);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('soft-failed', $tester->getDisplay());
    }

    /**
     * @param list<Response> $responses
     */
    private function handler(array $responses, ?HookStateStore $store = null): HookHandler
    {
        $store ??= new HookStateStore($this->home . '/.cache/ngramx/hook-state.json');
        $config = new StateConfig(homeDirectory: $this->home, envToken: 'token');
        $client = new StateClient($config, new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
            'http_errors' => false,
        ]));
        $emitter = new EventEmitter($config, $client, new EventSpool($this->home . '/.cache/ngramx/linear-events.jsonl'));
        $git = $this->createMock(GitRepositoryService::class);
        $git->method('getCurrentBranch')->willReturn('gig-5133-hooks');

        return new HookHandler(
            $emitter,
            $store,
            new TicketKeyResolver($git),
            $git,
            spawner: static function (): void {
            },
            sleepOnFlush: false,
        );
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
