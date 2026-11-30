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
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Domain\Shared\Clock;

/**
 * Approve or reject a submitted report. The `approve:expenses` scope is the route's; which report this caller may
 * decide is {@see ReportAccess}'s, and that is where the demo's two answers differ.
 */
final readonly class DecideReport
{
    public function __construct(
        private ExpenseReportRepository $reports,
        private ReportAccess $access,
        private Clock $clock,
    ) {
    }

    /**
     * @throws ReportNotFound when there is no such report, or it is not this caller's to see.
     * @throws NotAllowed     when deciding it is not theirs to do.
     */
    public function __invoke(Caller $caller, ReportId $id, bool $approve): ExpenseReport
    {
        $report = $this->access->toDecide($caller, $id);
        $now = $this->clock->now();
        $decided = $approve ? $report->approve($caller->subject, $now) : $report->reject($caller->subject, $now);
        $this->reports->save($decided);

        return $decided;
    }
}
