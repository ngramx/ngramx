<?php

declare(strict_types=1);

namespace Ngramx\Tests\Unit\Docker;

use Ngramx\Docker\DockerCompose;
use Ngramx\Docker\NetworkPoolReclaimer;
use PHPUnit\Framework\TestCase;

/**
 * Drives DockerCompose::up() against a fake `docker-compose` on PATH so the
 * prune-and-retry path is exercised end to end without a Docker daemon.
 */
class DockerComposeNetworkPoolRetryTest extends TestCase
{
    private string $binDir;
    private string $originalPath;

    protected function setUp(): void
    {
        $this->binDir = sys_get_temp_dir() . '/ngramx-netpool-' . bin2hex(random_bytes(4));
        mkdir($this->binDir);
        $this->originalPath = (string) getenv('PATH');
        putenv('PATH=' . $this->binDir . PATH_SEPARATOR . $this->originalPath);
    }

    protected function tearDown(): void
    {
        putenv('PATH=' . $this->originalPath);
        array_map('unlink', glob($this->binDir . '/*') ?: []);
        rmdir($this->binDir);
    }

    /**
     * Fake compose: the first $failures runs exit 1 with the pool error,
     * later runs succeed. Each run appends a line to calls.log.
     */
    private function installFakeCompose(int $failures): void
    {
        $script = <<<SH
#!/bin/sh
echo run >> "{$this->binDir}/calls.log"
count=\$(wc -l < "{$this->binDir}/calls.log")
if [ "\$count" -le {$failures} ]; then
  echo "failed to create network x_default: Error response from daemon: all predefined address pools have been fully subnetted" >&2
  exit 1
fi
exit 0
SH;
        $this->writeFakeCompose($script);
    }

    private function writeFakeCompose(string $script): void
    {
        file_put_contents($this->binDir . '/docker-compose', $script);
        chmod($this->binDir . '/docker-compose', 0755);
    }

    private function calls(): int
    {
        $log = $this->binDir . '/calls.log';

        return is_file($log) ? count(file($log) ?: []) : 0;
    }

    /**
     * @param-out int $prunes
     */
    private function reclaimerThatPrunes(int &$prunes, string $output = "Deleted Networks:\nstale_default\n"): NetworkPoolReclaimer
    {
        return new NetworkPoolReclaimer(function () use (&$prunes, $output): array {
            $prunes++;

            return [0, $output];
        });
    }

    public function test_up_prunes_networks_and_retries_once_when_pool_is_exhausted(): void
    {
        $this->installFakeCompose(failures: 1);
        $prunes = 0;
        $streamed = '';

        (new DockerCompose($this->reclaimerThatPrunes($prunes)))->up(
            '/nonexistent/docker-compose.yml',
            'proj',
            outputCallback: function (string $type, string $buffer) use (&$streamed): void {
                $streamed .= $buffer;
            },
        );

        $this->assertSame(1, $prunes);
        $this->assertSame(2, $this->calls());
        $this->assertStringContainsString('pruned 1 unused network(s) and retrying', $streamed);
    }

    public function test_up_with_build_also_retries(): void
    {
        $this->installFakeCompose(failures: 1);
        $prunes = 0;

        (new DockerCompose($this->reclaimerThatPrunes($prunes)))->upWithBuild(
            '/nonexistent/docker-compose.yml',
            'proj',
            static function (): void {
            },
        );

        $this->assertSame(1, $prunes);
        $this->assertSame(2, $this->calls());
    }

    public function test_up_does_not_retry_when_nothing_could_be_pruned(): void
    {
        $this->installFakeCompose(failures: 5);
        $prunes = 0;

        try {
            (new DockerCompose($this->reclaimerThatPrunes($prunes, '')))->up('/nonexistent/docker-compose.yml', 'proj');
            $this->fail('Expected up() to throw');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('fully subnetted', $e->getMessage());
            $this->assertStringContainsString('default-address-pools', $e->getMessage());
        }

        $this->assertSame(1, $prunes);
        $this->assertSame(1, $this->calls());
    }

    public function test_up_retries_only_once_when_pool_stays_exhausted(): void
    {
        $this->installFakeCompose(failures: 5);
        $prunes = 0;

        try {
            (new DockerCompose($this->reclaimerThatPrunes($prunes)))->up('/nonexistent/docker-compose.yml', 'proj');
            $this->fail('Expected up() to throw');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('default-address-pools', $e->getMessage());
        }

        $this->assertSame(1, $prunes);
        $this->assertSame(2, $this->calls());
    }

    public function test_up_does_not_prune_for_unrelated_failures(): void
    {
        $this->writeFakeCompose("#!/bin/sh\necho 'port is already allocated' >&2\nexit 1\n");
        $prunes = 0;

        try {
            (new DockerCompose($this->reclaimerThatPrunes($prunes)))->up('/nonexistent/docker-compose.yml', 'proj');
            $this->fail('Expected up() to throw');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('default-address-pools', $e->getMessage());
        }

        $this->assertSame(0, $prunes);
    }
}
