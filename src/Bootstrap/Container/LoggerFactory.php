<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/** Monolog to stderr, where the container's log collector reads it. */
final class LoggerFactory
{
    public function __invoke(ContainerInterface $container): LoggerInterface
    {
        return new Logger('acme-api', [new StreamHandler('php://stderr', Level::Info)], [new PsrLogMessageProcessor()]);
    }
}
