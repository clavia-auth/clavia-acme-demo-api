<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Http\Handler\ReadReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Shared\ReportDocument;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\ReadReport;
use Psr\Container\ContainerInterface;

final class ReadReportHandlerFactory
{
    public function __invoke(ContainerInterface $container): ReadReportHandler
    {
        return new ReadReportHandler(
            Services::get($container, ReadReport::class),
            Services::get($container, Responder::class),
            Services::get($container, ReportDocument::class),
        );
    }
}
