<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Expenses;

use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;

/**
 * Throw away a draft of one's own.
 *
 * Three answers, each from the one place that owns it: whether this caller may see the report and change it is
 * {@see ReportAccess}'s, scopes or relationships depending on how the demo is set up; whether a report may be
 * thrown away at all is the report's, which lets go of nothing it has been submitted for. Deleting is then two
 * steps, in this order: the report goes, and what was recorded about it follows. A record that outlives its
 * report grants nothing; a report that outlived its records would be one its own employee could no longer see.
 */
final readonly class DeleteReport
{
    public function __construct(
        private ExpenseReportRepository $reports,
        private ReportAccess $access,
    ) {
    }

    /**
     * @throws ReportNotFound    when there is no such report, or it is not this caller's to see.
     * @throws NotAllowed        when it is not theirs to change.
     * @throws NoDecision        when nobody could say, or the records could not be forgotten.
     * @throws \Acme\Expenses\Domain\Expenses\InvalidTransition when it is not a draft any more.
     */
    public function __invoke(Caller $caller, ReportId $id): void
    {
        $report = $this->access->theirs($caller, $id);
        $this->reports->delete($report->discard());
        $this->access->recordDeleted($report);
    }
}
