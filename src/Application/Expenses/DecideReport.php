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

/**
 * Approve or reject a submitted report. The `approve:expenses` scope is the route's; the one rule here is that
 * nobody decides their own.
 *
 * **This is the slice OpenFGA replaces.** A role says "may approve something"; which reports is a relationship —
 * a manager approves their own team's, finance approves above an amount — and that question goes to the decision
 * engine in the next slice, at exactly this line.
 */
final readonly class DecideReport
{
    public function __construct(private ExpenseReportRepository $reports, private Visibility $visible)
    {
    }

    /**
     * @throws ReportNotFound when there is no such report, or it is not this caller's to see.
     * @throws NotAllowed     when the report is the caller's own.
     */
    public function __invoke(Caller $caller, ReportId $id, bool $approve): ExpenseReport
    {
        $report = $this->visible->one($caller, $id);
        if ($report->belongsTo($caller->subject)) {
            throw NotAllowed::nobodyDecidesTheirOwn();
        }

        $now = $this->visible->now();
        $decided = $approve ? $report->approve($caller->subject, $now) : $report->reject($caller->subject, $now);
        $this->reports->save($decided);

        return $decided;
    }
}
