<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Secondary\Storage\RedisExpenseReports;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Psr\Container\ContainerInterface;
use Redis;

/** The reports, in Redis. The connection is lazy: this runs when a report is first read or written. */
final class ExpenseReportsFactory
{
    public function __invoke(ContainerInterface $container): ExpenseReportRepository
    {
        return new RedisExpenseReports(Services::get($container, Redis::class));
    }
}
