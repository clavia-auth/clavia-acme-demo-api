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

/** Hand one's own draft over for a decision. */
final readonly class SubmitReport
{
    public function __construct(
        private ExpenseReportRepository $reports,
        private ReportAccess $access,
        private Clock $clock,
    ) {
    }

    /**
     * @throws ReportNotFound when there is no such report, or it is not this caller's to see.
     * @throws NotAllowed     when it is not theirs to submit.
     */
    public function __invoke(Caller $caller, ReportId $id): ExpenseReport
    {
        $submitted = $this->access->theirs($caller, $id)->submit($this->clock->now());
        $this->reports->save($submitted);

        return $submitted;
    }
}
