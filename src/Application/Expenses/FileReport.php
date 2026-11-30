<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Expenses;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\Money;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Domain\Identity\CallerKind;
use Acme\Expenses\Domain\Shared\Clock;
use Acme\Expenses\Domain\Shared\RandomSource;

/**
 * File a new report, as a draft belonging to the person calling. The `write:expenses` scope is the route's.
 *
 * The report is saved first and recorded with {@see ReportAccess::recordFiled()} after: with relationships that
 * is a call to Clavia, and a report nobody can see yet is better than a relationship pointing at nothing.
 */
final readonly class FileReport
{
    public function __construct(
        private ExpenseReportRepository $reports,
        private ReportAccess $access,
        private Clock $clock,
        private RandomSource $random,
    ) {
    }

    /** @throws NotAllowed when an application acting as itself calls. */
    public function __invoke(Caller $caller, string $title, int $amount, string $currency): ExpenseReport
    {
        if ($caller->kind !== CallerKind::Person) {
            throw NotAllowed::onlyAPersonFilesReports();
        }

        $report = ExpenseReport::file(
            ReportId::generate($this->random),
            $caller->subject,
            $title,
            Money::of($amount, $currency),
            $this->clock->now(),
        );
        $this->reports->save($report);
        $this->access->recordFiled($report, $caller);

        return $report;
    }
}
