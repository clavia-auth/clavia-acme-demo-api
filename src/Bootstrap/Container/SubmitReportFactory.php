<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Application\Expenses\ReportAccess;
use Acme\Expenses\Application\Expenses\SubmitReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Shared\Clock;
use Psr\Container\ContainerInterface;

final class SubmitReportFactory
{
    public function __invoke(ContainerInterface $container): SubmitReport
    {
        return new SubmitReport(
            Services::get($container, ExpenseReportRepository::class),
            Services::get($container, ReportAccess::class),
            Services::get($container, Clock::class),
        );
    }
}
