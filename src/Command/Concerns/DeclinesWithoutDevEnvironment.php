<?php

declare(strict_types=1);

namespace Ngramx\Command\Concerns;

use Ngramx\Config\Schema\NgramxConfig;
use Ngramx\Output\OutputFormatter;

/**
 * Shared guard for commands that only make sense when the project has a
 * Docker dev environment (i.e. it does not declare `dev_environment: false`).
 */
trait DeclinesWithoutDevEnvironment
{
    /**
     * True (after telling the user) when the project has no dev environment
     * and the command should stop before touching Docker.
     */
    protected function declineWithoutDevEnvironment(NgramxConfig $config, OutputFormatter $formatter): bool
    {
        if ($config->devEnvironment) {
            return false;
        }

        $formatter->info('This project has no dev environment (dev_environment: false in ngramx.yml); nothing to do.');

        return true;
    }
}
