<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Secondary\Authorization\AccessApi;
use Acme\Expenses\Adapter\Secondary\Authorization\RelationshipReportAccess;
use Acme\Expenses\Application\Expenses\ReportAccess;
use Acme\Expenses\Application\Expenses\ScopeReportAccess;
use Acme\Expenses\Configuration\Authorization;
use Acme\Expenses\Configuration\Settings;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Psr\Container\ContainerInterface;

/**
 * Which way the API decides who may do what with a report, from `ACME_AUTHORIZATION`. The two answer the same
 * questions, and swapping them is the whole of the demo's fine-grained slice.
 */
final class ReportAccessFactory
{
    public function __invoke(ContainerInterface $container): ReportAccess
    {
        $reports = Services::get($container, ExpenseReportRepository::class);
        $settings = Services::get($container, Settings::class);

        return $settings->authorization === Authorization::Relationships
            ? new RelationshipReportAccess(
                $reports,
                Services::get($container, AccessApi::class),
                Services::get($container, AccessApi::class),
            )
            : new ScopeReportAccess($reports);
    }
}
