<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Http\Middleware\LogRefusals;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

final class LogRefusalsFactory
{
    public function __invoke(ContainerInterface $container): LogRefusals
    {
        return new LogRefusals(Services::get($container, LoggerInterface::class));
    }
}
