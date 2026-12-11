<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Command\Linear;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Ngramx\Command\Linear\EmitCommand;
use Ngramx\LinearState\EventEmitter;
use Ngramx\LinearState\EventSpool;
use Ngramx\LinearState\StateClient;
use Ngramx\LinearState\StateConfig;
use Ngramx\LinearState\WorktreeMode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class EmitCommandTest extends TestCase
{
    private string $home;
    private string $cwd;

    protected function setUp(): void
    {
        $this->home = sys_get_temp_dir() . '/ngramx-emit-cmd-' . uniqid('', true);
        $this->cwd = $this->home . '/checkout';
        mkdir($this->cwd . '/.ngramx', 0755, true);
        mkdir($this->home . '/.cache/ngramx', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->home);
    }

    public function test_command_is_configured(): void
    {
        $command = new EmitCommand();
        $this->assertSame('linear:emit', $command->getName());
        $this->assertTrue($command->getDefinition()->hasArgument('event'));
        $this->assertTrue($command->getDefinition()->hasArgument('ticket'));
    }

    public function test_review_cwd_blocks_work_started_without_force(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $emitter = $this->emitter([new Response(200, [], '{"ok":true}')]);
        $tester = new CommandTester(new EmitCommand($emitter));

        $code = $tester->execute([
            'event' => 'work.started',
            'ticket' => 'GIG-5132',
            '--cwd' => $this->cwd,
        ]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('review mode', $tester->getDisplay());
    }

    public function test_subdirectory_cwd_still_honours_review_mode(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::REVIEW);
        $nested = $this->cwd . '/src/App';
        mkdir($nested, 0755, true);
        $emitter = $this->emitter([new Response(200, [], '{"ok":true}')]);
        $tester = new CommandTester(new EmitCommand($emitter));

        $code = $tester->execute([
            'event' => 'work.started',
            'ticket' => 'GIG-5132',
            '--cwd' => $nested,
        ]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('review mode', $tester->getDisplay());
    }

    public function test_author_cwd_emits_successfully(): void
    {
        WorktreeMode::write($this->cwd, WorktreeMode::AUTHOR);
        $emitter = $this->emitter([new Response(200, [], '{"ok":true,"duplicate":false}')]);
        $tester = new CommandTester(new EmitCommand($emitter));

        $code = $tester->execute([
            'event' => 'work.started',
            'ticket' => 'gig-5132',
            '--cwd' => $this->cwd,
        ]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('Emitted work.started', $tester->getDisplay());
    }

    /**
     * @param list<Response> $responses
     */
    private function emitter(array $responses): EventEmitter
    {
        $client = new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
        $config = new StateConfig(homeDirectory: $this->home, envToken: 'token');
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
